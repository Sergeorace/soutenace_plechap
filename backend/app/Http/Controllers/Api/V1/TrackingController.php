<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Livraison;
use App\Services\Livraison\DeliveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Suivi public d'une livraison par numéro de suivi (RF-SUI-01/02/05/08).
 * Aucune authentification : seules des données non sensibles sont exposées
 * (statut, position livreur si récente, ETA, timeline).
 */
class TrackingController extends Controller
{
    private const POSITION_MAX_AGE = 120; // secondes — au-delà, position masquée

    public function __construct(private readonly DeliveryService $service) {}

    public function show(Request $request, string $numero): JsonResponse
    {
        $liv = Livraison::query()
            ->where('numero_suivi', $numero)
            ->with(['livreur.utilisateur:id,nom', 'commande.boutique:id,nom,adresse_retrait', 'adresse', 'historique'])
            ->firstOrFail();

        $position = $liv->livreur ? $this->service->dernierePosition($liv->livreur) : null;
        if ($position && $position['age_secondes'] > self::POSITION_MAX_AGE) {
            $position = null; // position périmée → non diffusée
        }

        $eta = in_array($liv->statut, ['assignee', 'acceptee', 'en_route_retrait', 'colis_recupere', 'en_cours_livraison', 'arrive_destination'])
            ? $this->service->eta($liv)
            : null;

        return response()->json([
            'livraison_id' => $liv->id,
            'numero_suivi' => $liv->numero_suivi,
            'statut' => $liv->statut,
            'urgence' => $liv->urgence,
            'cree_le' => $liv->cree_le,
            'livreur' => $liv->livreur ? [
                'nom' => $liv->livreur->utilisateur?->nom,
                'vehicule' => $liv->livreur->vehicule,
            ] : null,
            'retrait' => $liv->commande?->boutique ? [
                'nom' => $liv->commande->boutique->nom,
                'adresse' => $liv->commande->boutique->adresse_retrait,
            ] : null,
            'destination_quartier' => $liv->adresse?->quartier,
            'position' => $position,
            'eta' => $eta,
            'historique' => $liv->historique->map(fn ($h) => [
                'statut' => $h->statut,
                'date' => $h->date_statut ?? $h->cree_le,
            ])->values(),
        ]);
    }
}
