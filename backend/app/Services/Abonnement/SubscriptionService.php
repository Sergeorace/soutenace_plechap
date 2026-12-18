<?php

namespace App\Services\Abonnement;

use App\Models\Abonnement;
use App\Models\FactureAbonnement;
use App\Models\OffreAbonnement;
use App\Models\Paiement;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Abonnements (RF-ABO-01/02/04/05/09) : offres paramétrables, essai,
 * souscription facturée (paiement simulé), résiliation, limites articles.
 */
class SubscriptionService
{
    /** Abonnement actif le plus pertinent pour un utilisateur (compte/boutique/livreur). */
    public function abonnementActif(Utilisateur $user): ?Abonnement
    {
        return Abonnement::query()
            ->where('statut', 'actif')
            ->where(function ($q) use ($user) {
                $q->where('utilisateur_id', $user->id)
                    ->orWhereHas('boutique', fn ($b) => $b->where('utilisateur_id', $user->id))
                    ->orWhereHas('livreur', fn ($l) => $l->where('utilisateur_id', $user->id));
            })
            ->with('offre')
            ->latest('debut')
            ->first();
    }

    /** Offre effective de l'utilisateur : abonnement actif, sinon offre gratuite. */
    public function offreEffective(Utilisateur $user): ?OffreAbonnement
    {
        $actif = $this->abonnementActif($user);
        if ($actif?->offre) {
            return $actif->offre;
        }

        // Offre gratuite du profil dominant (commercant > livreur > client).
        $profil = $user->hasRole('commercant') ? 'commercant' : ($user->hasRole('livreur') ? 'livreur' : 'client');

        return OffreAbonnement::query()->where('profil', $profil)->where('prix_mensuel', 0)->where('active', true)->first();
    }

    /** Souscrit l'utilisateur à une offre : abonnement + facture + paiement. */
    public function souscrire(Utilisateur $user, string $offreId): Abonnement
    {
        $offre = OffreAbonnement::query()->where('active', true)->findOrFail($offreId);

        // Une seule souscription active à la fois.
        $existant = Abonnement::query()
            ->where('statut', 'actif')
            ->where('utilisateur_id', $user->id)
            ->exists();
        abort_if($existant, 422, 'Un abonnement est déjà actif.');

        return DB::transaction(function () use ($user, $offre) {
            $debut = now();
            $abonnement = Abonnement::query()->create([
                'statut' => $offre->prix_mensuel > 0 ? 'en_attente' : 'actif',
                'debut' => $debut,
                'echeance' => $debut->copy()->addMonth(),
                'essai_jusqu_au' => $offre->essai_jours ? $debut->copy()->addDays($offre->essai_jours) : null,
                'prochain_rappel_le' => $debut->copy()->subDays(5),
                'profil' => $offre->profil,
                'offre_abonnement_id' => $offre->id,
                'utilisateur_id' => $user->id,
            ]);

            $facture = FactureAbonnement::query()->create([
                'numero' => 'FAC-'.now()->format('ym').'-'.strtoupper(Str::random(6)),
                'montant' => (int) $offre->prix_mensuel,
                'devise' => $offre->devise ?? 'XOF',
                'statut' => $offre->prix_mensuel > 0 ? 'emise' : 'payee',
                'emise_le' => now(),
                'payee_le' => $offre->prix_mensuel > 0 ? null : now(),
                'abonnement_id' => $abonnement->id,
            ]);

            // Paiement de l'abonnement (simulateur mobile money — webhook).
            if ($offre->prix_mensuel > 0) {
                Paiement::query()->create([
                    'montant' => (int) $offre->prix_mensuel,
                    'devise' => $offre->devise ?? 'XOF',
                    'type' => 'abonnement',
                    'operateur' => 'tmoney',
                    'reference' => 'MM-'.strtoupper(Str::random(10)),
                    'statut' => 'en_attente',
                    'cle_idempotence' => 'abo-'.Str::uuid(),
                    'facture_abonnement_id' => $facture->id,
                    'initie_par_id' => $user->id,
                ]);
            }

            return $abonnement;
        });
    }

    /** Active un abonnement après confirmation du paiement (webhook). */
    public function activerApresPaiement(Paiement $paiement): void
    {
        $abonnement = $paiement->facture?->abonnement;
        if (! $abonnement || $abonnement->statut === 'actif') {
            return;
        }
        $abonnement->statut = 'actif';
        $abonnement->save();
        $facture = $paiement->facture;
        $facture->statut = 'payee';
        $facture->payee_le = now();
        $facture->save();
    }

    /** Résiliation : l'abonnement court jusqu'à l'échéance puis expire. */
    public function resilier(Abonnement $abonnement): Abonnement
    {
        abort_unless(in_array($abonnement->statut, ['actif', 'en_attente'], true), 422);
        $abonnement->statut = 'annule';
        $abonnement->save();

        return $abonnement;
    }

    /** Nombre max d'articles autorisés par l'offre effective (null = illimité). */
    public function limiteArticles(Utilisateur $user): ?int
    {
        $offre = $this->offreEffective($user);

        return $offre?->limite_articles;
    }
}
