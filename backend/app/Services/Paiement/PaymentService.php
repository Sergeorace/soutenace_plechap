<?php

namespace App\Services\Paiement;

use App\Models\Abonnement;
use App\Models\Boutique;
use App\Models\CaisseLivreur;
use App\Models\Commande;
use App\Models\Commission;
use App\Models\EcritureComptable;
use App\Models\JournalAudit;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\OperationPortefeuille;
use App\Models\Paiement;
use App\Models\Portefeuille;
use App\Models\Remboursement;
use App\Models\Reversement;
use App\Models\Sequestre;
use App\Models\Utilisateur;
use App\Services\Abonnement\SubscriptionService;
use App\Services\Livraison\DeliveryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Paiements Pléchap (RF-PAI-01/02/04/05/06/07/10) : mobile money simulé,
 * webhook signé et idempotent, séquestre libéré à la livraison, encaissement
 * à la livraison, reversements livreur/commerçant, journal inaltérable.
 */
class PaymentService
{
    /** Initie un paiement mobile money simulé pour une commande. */
    public function initierPourCommande(Commande $commande, string $operateur = 'tmoney', ?Utilisateur $auteur = null, ?string $cleIdempotence = null): Paiement
    {
        abort_if($commande->paiements()->where('statut', 'confirme')->exists(), 422, 'Commande déjà payée.');

        // Idempotence : même clé → même paiement.
        if ($cleIdempotence) {
            $existant = $commande->paiements()->where('cle_idempotence', $cleIdempotence)->first();
            if ($existant) {
                return $existant;
            }
        }

        return Paiement::query()->create([
            'montant' => $commande->total,
            'devise' => $commande->devise ?? 'XOF',
            'type' => 'commande',
            'operateur' => $operateur,
            'reference' => 'MM-'.strtoupper(Str::random(10)),
            'statut' => 'en_attente',
            'cle_idempotence' => $cleIdempotence ?? 'pay-'.Str::uuid(),
            'commande_id' => $commande->id,
            'initie_par_id' => $auteur?->id ?? $commande->utilisateur_id,
            'payload_webhook' => json_encode(['simule' => true]),
        ]);
    }

    /**
     * Confirme un paiement via webhook opérateur (RF-PAI-01/10) :
     * signature HMAC obligatoire, idempotent, séquestre + journal.
     */
    public function confirmerWebhook(string $reference, string $signature, array $payload = []): Paiement
    {
        $secret = config('services.mobile_money.webhook_secret', 'plechap-sim-secret');
        $attendu = hash_hmac('sha256', $reference.'|'.json_encode($payload), $secret);
        abort_unless(hash_equals($attendu, $signature), 401, 'Signature webhook invalide.');

        return DB::transaction(function () use ($reference) {
            $paiement = Paiement::query()->where('reference', $reference)->lockForUpdate()->firstOrFail();

            // Idempotent : un webhook rejoué ne change rien.
            if ($paiement->statut === 'confirme') {
                return $paiement;
            }
            abort_unless(in_array($paiement->statut, ['initie', 'en_attente'], true), 422, 'Paiement non confirmable.');

            $paiement->statut = 'confirme';
            $paiement->confirme_le = now();
            $paiement->save();

            // Séquestre du montant jusqu'à la livraison (RF-PAI-02).
            Sequestre::query()->create([
                'montant' => $paiement->montant,
                'devise' => $paiement->devise ?? 'XOF',
                'statut' => 'bloque',
                'bloque_le' => now(),
                'paiement_id' => $paiement->id,
            ]);

            $this->journaliser('Encaissement '.$paiement->reference, (int) $paiement->montant, 'credit',
                $paiement->devise ?? 'XOF', $paiement->id, null, $paiement->commande_id);

            // Paiement d'abonnement → activation de l'abonnement.
            if ($paiement->type === 'abonnement') {
                app(SubscriptionService::class)->activerApresPaiement($paiement);
            }

            return $paiement;
        });
    }

    /** Rejette un paiement via webhook (opérateur). */
    public function rejeterWebhook(string $reference, string $signature): Paiement
    {
        $secret = config('services.mobile_money.webhook_secret', 'plechap-sim-secret');
        $attendu = hash_hmac('sha256', $reference.'|rejet', $secret);
        abort_unless(hash_equals($attendu, $signature), 401, 'Signature webhook invalide.');

        $paiement = Paiement::query()->where('reference', $reference)->firstOrFail();
        abort_unless(in_array($paiement->statut, ['initie', 'en_attente'], true), 422);
        $paiement->statut = 'refuse';
        $paiement->save();

        return $paiement;
    }

    /**
     * Libère le séquestre d'une commande livrée : crédite le portefeuille de
     * la boutique (net de commission si abonnement actif) — RF-PAI-02/07.
     */
    public function libererSequestre(Commande $commande): void
    {
        $paiement = $commande->paiements()->where('statut', 'confirme')->latest('confirme_le')->first();
        $sequestre = $paiement?->sequestre;
        if (! $sequestre || $sequestre->statut !== 'bloque') {
            return;
        }

        DB::transaction(function () use ($sequestre, $paiement, $commande) {
            $sequestre->statut = 'libere';
            $sequestre->libere_le = now();
            $sequestre->save();

            $montant = (int) $sequestre->montant;
            $portefeuille = $this->portefeuilleBoutique($commande->boutique_id, create: true);

            // Commission prélevée si l'abonnement de la boutique a un taux.
            $taux = $this->tauxCommission($commande->boutique_id);
            $commission = $taux > 0 ? (int) round($montant * $taux / 100) : 0;
            $net = $montant - $commission;

            $portefeuille->solde += $net;
            $portefeuille->save();
            OperationPortefeuille::query()->create([
                'type' => 'liberation',
                'montant' => $net,
                'devise' => $sequestre->devise ?? 'XOF',
                'libelle' => 'Séquestre libéré — commande '.$commande->numero,
                'reference_id' => $sequestre->id,
                'portefeuille_id' => $portefeuille->id,
                'date_op' => now(),
            ]);
            if ($commission > 0) {
                Commission::query()->create([
                    'taux' => $taux,
                    'montant' => $commission,
                    'devise' => $sequestre->devise ?? 'XOF',
                    'commande_id' => $commande->id,
                    'livraison_id' => $commande->livraison?->id,
                ]);
            }

            $this->journaliser('Libération séquestre '.$paiement->reference, $montant, 'debit',
                $sequestre->devise ?? 'XOF', $paiement->id, $portefeuille->id, $sequestre->id);
        });
    }

    /** Paiement à la livraison encaissé par le livreur (RF-PAI-04). */
    public function encaisserALaLivraison(Livraison $livraison, Livreur $livreur): Paiement
    {
        abort_if($livraison->commande?->paiements()->where('operateur', 'especes')->exists() ?? false, 422, 'Paiement déjà enregistré.');

        return DB::transaction(function () use ($livraison, $livreur) {
            $paiement = Paiement::query()->create([
                'montant' => (int) ($livraison->montant_encaisse ?? $livraison->commande?->total ?? 0),
                'devise' => $livraison->devise_encaisse ?? 'XOF',
                'type' => 'commande',
                'operateur' => 'especes',
                'reference' => 'ESP-'.strtoupper(Str::random(10)),
                'statut' => 'confirme',
                'confirme_le' => now(),
                'cle_idempotence' => 'esp-'.Str::uuid(),
                'commande_id' => $livraison->commande_id,
                'initie_par_id' => $livreur->utilisateur_id,
                'payload_webhook' => json_encode(['mode' => 'livraison']),
            ]);

            $this->journaliser('Encaissement espèces '.$paiement->reference, (int) $paiement->montant, 'credit',
                $paiement->devise ?? 'XOF', $paiement->id, null, $livraison->id);

            return $paiement;
        });
    }

    /** Reversement d'espèces du livreur vers la plateforme (RF-PAI-06). */
    public function reversementLivreur(Livreur $livreur, int $montant, ?string $referenceTx = null): Reversement
    {
        abort_if($montant <= 0, 422, 'Montant invalide.');
        $du = app(DeliveryService::class)->soldeCaisse($livreur);
        abort_if($montant > $du, 422, 'Montant supérieur au solde de caisse.');

        $caisse = $livreur->caisse ?? CaisseLivreur::query()->create([
            'livreur_id' => $livreur->id, 'solde_especes' => 0, 'plafond' => 100000, 'devise' => 'XOF',
        ]);

        return Reversement::query()->create([
            'montant' => $montant,
            'devise' => 'XOF',
            'reference_tx' => $referenceTx ?? 'REV-'.strtoupper(Str::random(8)),
            'statut' => 'effectue',
            'demande_le' => now(),
            'effectue_le' => now(),
            'caisse_livreur_id' => $caisse->id,
        ]);
    }

    /** Reversement du portefeuille boutique vers l'opérateur (RF-PAI-07). */
    public function reversementBoutique(Boutique $boutique, int $montant): OperationPortefeuille
    {
        abort_if($montant <= 0, 422, 'Montant invalide.');

        return DB::transaction(function () use ($boutique, $montant) {
            $portefeuille = $this->portefeuilleBoutique($boutique->id, create: true);
            abort_if($montant > (int) $portefeuille->solde, 422, 'Solde insuffisant.');

            $portefeuille->solde -= $montant;
            $portefeuille->save();

            return OperationPortefeuille::query()->create([
                'type' => 'debit',
                'montant' => $montant,
                'devise' => $portefeuille->devise ?? 'XOF',
                'libelle' => 'Reversement boutique '.$boutique->nom,
                'reference_id' => $portefeuille->id,
                'portefeuille_id' => $portefeuille->id,
                'date_op' => now(),
            ]);
        });
    }

    /**
     * Remboursement (RF-PAI-08) : tracé dans `remboursement`, écriture
     * comptable au débit, séquestre annulé si remboursement total.
     */
    public function rembourser(Paiement $paiement, int $montant, string $motif, Utilisateur $auteur): Remboursement
    {
        abort_unless($paiement->statut === 'confirme', 422, 'Seul un paiement confirmé est remboursable.');
        abort_if($montant <= 0 || $montant > (int) $paiement->montant, 422, 'Montant de remboursement invalide.');

        return DB::transaction(function () use ($paiement, $montant, $motif, $auteur) {
            $remboursement = Remboursement::query()->create([
                'montant' => $montant,
                'devise' => $paiement->devise ?? 'XOF',
                'motif' => $motif,
                'statut' => 'effectue',
                'paiement_id' => $paiement->id,
                'demande_par_id' => $auteur->id,
                'traite_le' => now(),
            ]);

            $this->journaliser('Remboursement '.$paiement->reference, $montant, 'debit',
                $paiement->devise ?? 'XOF', $paiement->id, null, $remboursement->id);

            // Remboursement total → le paiement passe à `rembourse` et le
            // séquestre encore bloqué est annulé.
            if ($montant >= (int) $paiement->montant) {
                $paiement->statut = 'rembourse';
                $paiement->save();
                $sequestre = $paiement->sequestre;
                if ($sequestre && $sequestre->statut === 'bloque') {
                    $sequestre->statut = 'annule';
                    $sequestre->save();
                }
            }

            JournalAudit::query()->create([
                'action' => 'paiement.remboursement',
                'cible' => 'paiement',
                'cible_id' => $paiement->id,
                'details' => json_encode(['montant' => $montant, 'motif' => $motif]),
                'date_action' => now(),
                'utilisateur_id' => $auteur->id,
            ]);

            return $remboursement;
        });
    }

    /** Journal inaltérable (RF-PAI-10) — insert-only, jamais d'update/delete. */
    public function journaliser(string $libelle, int $montant, string $sens, ?string $devise = 'XOF', ?string $paiementId = null, ?string $portefeuilleId = null, ?string $referenceId = null): EcritureComptable
    {
        abort_unless(in_array($sens, ['debit', 'credit'], true), 422);

        return EcritureComptable::query()->create([
            'libelle' => $libelle,
            'montant' => $montant,
            'devise' => $devise ?? 'XOF',
            'sens' => $sens,
            'date_ecr' => now(),
            'paiement_id' => $paiementId,
            'portefeuille_id' => $portefeuilleId,
            'reference_id' => $referenceId,
        ]);
    }

    /** Portefeuille d'une boutique (créé à la demande). */
    public function portefeuilleBoutique(string $boutiqueId, bool $create = false): ?Portefeuille
    {
        $p = Portefeuille::query()->where('boutique_id', $boutiqueId)->where('type', 'boutique')->first();
        if (! $p && $create) {
            $p = Portefeuille::query()->create([
                'type' => 'boutique',
                'solde' => 0,
                'devise' => 'XOF',
                'boutique_id' => $boutiqueId,
            ]);
        }

        return $p;
    }

    /** Taux de commission de l'abonnement actif de la boutique (0 si aucun). */
    private function tauxCommission(string $boutiqueId): float
    {
        $abonnement = Abonnement::query()
            ->where('boutique_id', $boutiqueId)
            ->where('statut', 'actif')
            ->with('offre')
            ->latest('debut')
            ->first();

        return (float) ($abonnement?->offre?->taux_commission ?? 0);
    }
}
