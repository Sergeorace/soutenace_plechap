<?php

namespace App\Services\Commande;

use App\Models\Adresse;
use App\Models\Article;
use App\Models\Boutique;
use App\Models\Commande;
use App\Models\HistoriqueCommande;
use App\Models\LigneCommande;
use App\Models\LignePanier;
use App\Models\MouvementStock;
use App\Models\Panier;
use App\Models\TarifLivraison;
use App\Models\Utilisateur;
use App\Services\Livraison\DeliveryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Logique métier commandes (RF-CMD-02/04/06/07) : scission du panier par
 * boutique, calcul des frais par zones, cycle de vie et stock.
 */
class OrderService
{
    /**
     * Résout le panier : utilisateur connecté, jeton invité, ou fusion des deux.
     */
    public function resolvePanier(?Utilisateur $user, ?string $guestToken): Panier
    {
        if ($user) {
            $panier = Panier::query()->where('utilisateur_id', $user->id)->latest('cree_le')->first();

            // Fusion d'un panier invité éventuel.
            if ($guestToken) {
                $invite = Panier::query()->where('jeton_invite', $guestToken)->whereNull('utilisateur_id')->first();
                if ($invite && $invite->id !== $panier?->id) {
                    $this->fusionner($invite, $panier ?? $this->creerPour($user));
                }
            }

            return $panier ?? $this->creerPour($user);
        }

        abort_unless($guestToken, 422, 'Jeton de panier invité requis (X-Guest-Token).');

        return Panier::query()->firstOrCreate(
            ['jeton_invite' => $guestToken],
            ['jeton_invite' => $guestToken]
        );
    }

    private function creerPour(Utilisateur $user): Panier
    {
        return Panier::query()->create([
            'jeton_invite' => (string) Str::uuid(),
            'utilisateur_id' => $user->id,
        ]);
    }

    private function fusionner(Panier $source, Panier $cible): void
    {
        DB::transaction(function () use ($source, $cible) {
            foreach ($source->lignes as $ligne) {
                $existante = $cible->lignes()
                    ->where('article_id', $ligne->article_id)
                    ->where('variante_article_id', $ligne->variante_article_id)
                    ->first();
                if ($existante) {
                    $existante->quantite += $ligne->quantite;
                    $existante->save();
                    $ligne->delete();
                } else {
                    $ligne->panier_id = $cible->id;
                    $ligne->save();
                }
            }
            $source->delete();
        });
    }

    /** Ajoute ou incrémente une ligne de panier. */
    public function addLigne(Panier $panier, string $articleId, ?string $varianteId, int $quantite): LignePanier
    {
        $article = Article::query()->with('boutique')->findOrFail($articleId);
        abort_unless($article->etat === 'publie' && $article->boutique?->statut === 'active', 422, 'Article indisponible.');

        if ($varianteId) {
            $variante = $article->variantes()->findOrFail($varianteId);
            abort_if($article->suivi_stock && $variante->stock !== null && $variante->stock < $quantite, 422, 'Stock insuffisant pour cette variante.');
        } elseif ($article->suivi_stock && $article->stock !== null) {
            $deja = (int) $panier->lignes()->where('article_id', $articleId)->whereNull('variante_article_id')->sum('quantite');
            abort_if($article->stock < $deja + $quantite, 422, 'Stock insuffisant.');
        }

        $ligne = $panier->lignes()
            ->where('article_id', $articleId)
            ->where('variante_article_id', $varianteId)
            ->first();

        if ($ligne) {
            $ligne->quantite += $quantite;
            $ligne->save();

            return $ligne;
        }

        return $panier->lignes()->create([
            'article_id' => $articleId,
            'variante_article_id' => $varianteId,
            'quantite' => $quantite,
        ]);
    }

    /**
     * Crée les commandes à partir du panier : une commande par boutique
     * (RF-CMD-02), avec instantané des prix et des frais de livraison.
     *
     * @param  array{adresse?: array, adresse_id?: ?string, mode_paiement: string, creneau?: ?string, urgence?: string, cle_idempotence?: ?string}  $params
     * @return list<Commande>
     */
    public function creerCommandes(Panier $panier, ?Utilisateur $user, array $params): array
    {
        $lignes = $panier->lignes()->with(['article.boutique.parametres', 'variante'])->get();
        abort_if($lignes->isEmpty(), 422, 'Le panier est vide.');

        $adresse = $this->resoudreAdresse($params, $user);

        // Idempotence : même clé → même commandes.
        if (! empty($params['cle_idempotence'])) {
            $existantes = Commande::query()->where('cle_idempotence', $params['cle_idempotence'])->get();
            if ($existantes->isNotEmpty()) {
                return $existantes->all();
            }
        }

        $modePaiement = $params['mode_paiement'];
        $urgence = $params['urgence'] ?? 'standard';
        $creneau = $params['creneau'] ?? null;

        $groupes = $lignes->groupBy(fn (LignePanier $l) => $l->article->boutique_id);

        return DB::transaction(function () use ($groupes, $panier, $user, $adresse, $modePaiement, $urgence, $creneau, $params) {
            $commandes = [];

            foreach ($groupes as $boutiqueId => $lignesBoutique) {
                /** @var Boutique $boutique */
                $boutique = Boutique::query()->findOrFail($boutiqueId);
                abort_unless($boutique->statut === 'active', 422, "La boutique « {$boutique->nom} » n'accepte pas de commandes.");

                // Vérification du stock avant création.
                foreach ($lignesBoutique as $l) {
                    $this->verifierStock($l);
                }

                $sousTotal = 0;
                $lignesData = [];
                foreach ($lignesBoutique as $l) {
                    $prix = $l->variante?->prix ?? $l->article->prix;
                    $sousTotal += $prix * $l->quantite;
                    $lignesData[] = [
                        'article_id' => $l->article_id,
                        'variante_article_id' => $l->variante_article_id,
                        'quantite' => $l->quantite,
                        'prix_unitaire' => $prix,
                        'devise' => 'XOF',
                    ];
                }

                $frais = $this->calculerFrais($boutique, $adresse, $urgence);
                // Livraison offerte au-delà du seuil boutique (RF-BOU-04).
                $seuil = (int) ($boutique->parametres?->seuil_livraison_offerte ?? 0);
                if ($seuil > 0 && $sousTotal >= $seuil) {
                    $frais = 0;
                }

                $statut = in_array($modePaiement, ['mobile_money', 'mixte'], true)
                    ? 'en_attente_paiement'
                    : 'en_attente_confirmation';

                $commande = Commande::query()->create([
                    'numero' => $this->numero(),
                    'total' => $sousTotal,
                    'devise' => 'XOF',
                    'frais_livraison' => $frais,
                    'devise_frais' => 'XOF',
                    'montant_acompte' => 0,
                    'mode_paiement' => $modePaiement,
                    'statut' => $statut,
                    'cle_idempotence' => $params['cle_idempotence'] ?? null,
                    'adresse_id' => $adresse?->id,
                    'utilisateur_id' => $user?->id,
                    'boutique_id' => $boutiqueId,
                    'panier_id' => $panier->id,
                    'creneau' => $creneau,
                    'urgence' => $urgence,
                ]);

                // Créneau et urgence portés par la future livraison (RF-LIV-03).
                $commentaire = trim(implode(' · ', array_filter([
                    $creneau ? "Créneau : {$creneau}" : null,
                    $urgence !== 'standard' ? "Urgence : {$urgence}" : null,
                ])));

                foreach ($lignesData as $ld) {
                    LigneCommande::query()->create($ld + ['commande_id' => $commande->id]);
                }

                HistoriqueCommande::query()->create([
                    'commande_id' => $commande->id,
                    'statut' => $statut,
                    'auteur_id' => $user?->id,
                    'commentaire' => $commentaire !== '' ? $commentaire : null,
                ]);

                $commandes[] = $commande;
            }

            // Le panier est soldé (lignes supprimées) mais conservé : son
            // jeton_invite sert de preuve d'accès invité (RF-CMD-09).
            $panier->lignes()->delete();

            return $commandes;
        });
    }

    /** Confirme une commande côté commerçant : décrémente le stock. */
    public function confirmer(Commande $commande, Utilisateur $auteur): Commande
    {
        abort_unless(in_array($commande->statut, ['en_attente_confirmation', 'en_attente_paiement'], true), 422, 'Commande non confirmable dans cet état.');

        return DB::transaction(function () use ($commande, $auteur) {
            $commande = Commande::query()->whereKey($commande->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($commande->statut, ['en_attente_confirmation', 'en_attente_paiement'], true), 422, 'Commande déjà traitée.');

            foreach ($commande->lignes as $ligne) {
                $this->decrementerStock($ligne->article, $ligne->variante, $ligne->quantite, $auteur, "Commande {$commande->numero}");
            }

            $commande->statut = 'confirmee';
            $commande->save();

            HistoriqueCommande::query()->create([
                'commande_id' => $commande->id,
                'statut' => 'confirmee',
                'auteur_id' => $auteur->id,
                'commentaire' => 'Confirmée par le commerçant.',
            ]);

            // La livraison est créée dès la confirmation (RF-LIV-01) et attend
            // un livreur (attribution manuelle ou automatique).
            app(DeliveryService::class)->creerPourCommande($commande, $commande->creneau, $commande->urgence ?? 'standard', $auteur);

            return $commande;
        });
    }

    /** Annule une commande (client avant expédition, ou commerçant). */
    public function annuler(Commande $commande, ?Utilisateur $auteur, ?string $motif = null): Commande
    {
        abort_if(in_array($commande->statut, ['livree', 'cloturee', 'annulee', 'retournee'], true), 422, 'Commande non annulable.');

        return DB::transaction(function () use ($commande, $auteur, $motif) {
            $commande = Commande::query()->whereKey($commande->id)->lockForUpdate()->firstOrFail();
            abort_if(in_array($commande->statut, ['livree', 'cloturee', 'annulee', 'retournee'], true), 422, 'Commande non annulable.');

            // Remise en stock si elle avait été décrémentée.
            if ($commande->stockDecremente()) {
                foreach ($commande->lignes as $ligne) {
                    $this->remettreStock($ligne->article, $ligne->variante, $ligne->quantite, $auteur, "Annulation {$commande->numero}");
                }
            }

            $commande->statut = 'annulee';
            $commande->save();

            HistoriqueCommande::query()->create([
                'commande_id' => $commande->id,
                'statut' => 'annulee',
                'auteur_id' => $auteur?->id,
                'commentaire' => $motif,
            ]);

            return $commande;
        });
    }

    /** Frais de livraison boutique → adresse (RF-CMD-04, RF-ADR-05). */
    public function calculerFrais(Boutique $boutique, ?Adresse $adresse, string $urgence = 'standard'): int
    {
        $zoneDepart = $boutique->parametres?->zone_id;
        $zoneArrivee = $adresse?->zone_id;

        if (! $zoneDepart || ! $zoneArrivee) {
            // Pas de grille applicable : tarif forfaitaire de repli.
            return 2500;
        }

        $tarif = TarifLivraison::query()
            ->where('zone_depart_id', $zoneDepart)
            ->where('zone_arrivee_id', $zoneArrivee)
            ->where('urgence', $urgence)
            ->where('actif', true)
            ->orderByRaw('boutique_id IS NULL') // tarif boutique prioritaire
            ->orderByRaw('boutique_id = ?', [$boutique->id])
            ->first();

        return (int) ($tarif?->montant ?? 2500);
    }

    /** Devis pour le tunnel : frais par boutique du panier. */
    public function devis(Panier $panier, ?Adresse $adresse, string $urgence = 'standard'): array
    {
        $lignes = $panier->lignes()->with('article.boutique.parametres')->get();
        $groupes = $lignes->groupBy(fn (LignePanier $l) => $l->article->boutique_id);

        $resultat = [];
        foreach ($groupes as $boutiqueId => $ls) {
            $boutique = Boutique::query()->find($boutiqueId);
            $sousTotal = $ls->sum(fn (LignePanier $l) => ($l->variante?->prix ?? $l->article->prix) * $l->quantite);
            $frais = $boutique ? $this->calculerFrais($boutique, $adresse, $urgence) : 0;
            $seuil = (int) ($boutique?->parametres?->seuil_livraison_offerte ?? 0);
            if ($seuil > 0 && $sousTotal >= $seuil) {
                $frais = 0;
            }
            $resultat[] = [
                'boutique_id' => $boutiqueId,
                'boutique_nom' => $boutique?->nom,
                'sous_total' => $sousTotal,
                'frais_livraison' => $frais,
                'total' => $sousTotal + $frais,
                'nb_articles' => $ls->count(),
            ];
        }

        return $resultat;
    }

    private function resoudreAdresse(array $params, ?Utilisateur $user): ?Adresse
    {
        if (! empty($params['adresse_id'])) {
            $adresse = Adresse::query()->findOrFail($params['adresse_id']);
            if ($user && $adresse->utilisateur_id && $adresse->utilisateur_id !== $user->id) {
                abort(403, 'Adresse inexistante.');
            }

            return $adresse;
        }

        if (empty($params['adresse'])) {
            return null;
        }

        return $this->creerAdresse($params['adresse'], $user);
    }

    /** @param array<string, mixed> $data */
    public function creerAdresse(array $data, ?Utilisateur $user): Adresse
    {
        // Zone résolue par position si fournie, sinon explicite.
        $zoneId = $data['zone_id'] ?? null;
        if (! $zoneId && isset($data['latitude'], $data['longitude'])) {
            $zoneId = $this->zoneDepuisPosition((float) $data['latitude'], (float) $data['longitude']);
        }
        abort_if(! $zoneId, 422, 'Zone de livraison introuvable pour cette position.');

        $adresse = new Adresse;
        $adresse->utilisateur_id = $user?->id;
        $adresse->zone_id = $zoneId;
        $adresse->quartier = $data['quartier'] ?? null;
        $adresse->ville = $data['ville'] ?? 'Lomé';
        $adresse->repere = $data['repere'] ?? null;
        $adresse->precisions = $data['precisions'] ?? null;
        $adresse->code_lieu = $data['code_lieu'] ?? null;
        $adresse->libelle = $data['libelle'] ?? null;
        $adresse->principale = $data['principale'] ?? false;
        $adresse->save();

        if (isset($data['latitude'], $data['longitude'])) {
            DB::statement(
                'UPDATE adresse SET position = ST_GeogFromText(?) WHERE id = ?',
                ["SRID=4326;POINT({$data['longitude']} {$data['latitude']})", $adresse->id]
            );
        }

        return $adresse;
    }

    /** Zone contenant une position GPS (RF-ADR-05). */
    public function zoneDepuisPosition(float $lat, float $lon): ?string
    {
        $result = DB::selectOne(
            'SELECT id FROM zone WHERE supprime_le IS NULL AND contour IS NOT NULL AND ST_Covers(contour, ST_GeogFromText(?)) LIMIT 1',
            ["SRID=4326;POINT({$lon} {$lat})"]
        );

        return $result?->id;
    }

    private function verifierStock(LignePanier $l): void
    {
        $article = $l->article;
        if ($l->variante) {
            if ($article->suivi_stock && $l->variante->stock !== null && $l->variante->stock < $l->quantite) {
                throw ValidationException::withMessages(['stock' => "Stock insuffisant pour « {$article->titre} — {$l->variante->libelle} »."]);
            }
        } elseif ($article->suivi_stock && $article->stock !== null && $article->stock < $l->quantite) {
            throw ValidationException::withMessages(['stock' => "Stock insuffisant pour « {$article->titre} »."]);
        }
    }

    private function decrementerStock(Article $article, $variante, int $quantite, ?Utilisateur $auteur = null, ?string $motif = null): void
    {
        if (! $article->suivi_stock) {
            return;
        }
        if ($variante) {
            $variante->stock = max(0, ($variante->stock ?? 0) - $quantite);
            $variante->save();
            MouvementStock::query()->create([
                'type' => 'vente',
                'quantite' => -$quantite,
                'article_id' => $article->id,
                'variante_article_id' => $variante->id,
                'auteur_id' => $auteur?->id,
                'motif' => $motif,
            ]);
            if (($variante->stock ?? 0) === 0 && $article->etat === 'publie') {
                $article->etat = 'epuise';
                $article->save();
            }
        } else {
            $article->stock = max(0, ($article->stock ?? 0) - $quantite);
            if ($article->stock === 0 && $article->etat === 'publie') {
                $article->etat = 'epuise';
            }
            $article->save();
            MouvementStock::query()->create([
                'type' => 'vente',
                'quantite' => -$quantite,
                'article_id' => $article->id,
                'auteur_id' => $auteur?->id,
                'motif' => $motif,
            ]);
        }
    }

    /** Remise en stock publique (annulation/refus commerçant). */
    public function remettreStock(Article $article, $variante, int $quantite, ?Utilisateur $auteur = null, ?string $motif = null): void
    {
        if (! $article->suivi_stock) {
            return;
        }
        MouvementStock::query()->create([
            'type' => 'annulation',
            'quantite' => $quantite,
            'article_id' => $article->id,
            'variante_article_id' => $variante?->id,
            'auteur_id' => $auteur?->id,
            'motif' => $motif,
        ]);
        if ($variante) {
            $variante->stock = ($variante->stock ?? 0) + $quantite;
            $variante->save();
        } else {
            $article->stock = ($article->stock ?? 0) + $quantite;
            if ($article->etat === 'epuise' && $article->stock > 0) {
                $article->etat = 'publie';
            }
            $article->save();
        }
    }

    private function numero(): string
    {
        $prefix = 'CMD-'.now()->format('Ymd');
        $count = Commande::query()->where('numero', 'like', $prefix.'-%')->count() + 1;

        return $prefix.'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
