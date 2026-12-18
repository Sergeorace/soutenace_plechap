<?php

use App\Models\Boutique;
use App\Models\Livraison;
use App\Models\Livreur;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Canaux privés Pléchap (suivi livraison, offres livreur)
|--------------------------------------------------------------------------
*/

if (! function_exists('livraisonVisiblePour')) {
    function livraisonVisiblePour(Livraison $livraison, $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->hasRole('administrateur') || $user->hasRole('gestionnaire')) {
            return true;
        }
        if ($livraison->livreur?->utilisateur_id === $user->id) {
            return true;
        }
        $commande = $livraison->commande;
        if ($commande?->utilisateur_id === $user->id) {
            return true;
        }
        $boutique = $commande?->boutique;

        return $boutique && ($boutique->utilisateur_id === $user->id
            || $boutique->employes()->where('utilisateur_id', $user->id)->where('actif', true)->exists());
    }
}

Broadcast::channel('delivery.{id}', function ($user, string $id) {
    $livraison = Livraison::query()->with('livreur.utilisateur', 'commande.boutique.employes')->find($id);

    return $livraison && livraisonVisiblePour($livraison, $user);
});

Broadcast::channel('livraison.{numero}', function ($user, string $numero) {
    $livraison = Livraison::query()->with('livreur.utilisateur', 'commande.boutique.employes')
        ->where('numero_suivi', $numero)->first();

    return $livraison && livraisonVisiblePour($livraison, $user);
});

Broadcast::channel('livreur.{id}', fn ($user, string $id) => (string) optional(Livreur::query()->find($id))->utilisateur_id === (string) $user->id
    || $user->hasRole('administrateur'));

Broadcast::channel('courier.{livreurId}', fn ($user, string $livreurId) => (string) optional(Livreur::query()->find($livreurId))->utilisateur_id === (string) $user->id
    || $user->hasRole('administrateur'));

Broadcast::channel('boutique.{id}', function ($user, string $id) {
    $boutique = Boutique::query()->find($id);

    return $boutique && ($boutique->utilisateur_id === $user->id
        || $boutique->employes()->where('utilisateur_id', $user->id)->where('actif', true)->exists()
        || $user->hasRole('administrateur') || $user->hasRole('gestionnaire'));
});
