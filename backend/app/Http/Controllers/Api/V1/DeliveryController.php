<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Boutique;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Services\Livraison\DeliveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Livraisons côté client / commerçant / admin (RF-LIV-01/04/05, RF-SUI-01/04/06).
 */
class DeliveryController extends Controller
{
    public function __construct(private readonly DeliveryService $service) {}

    /** Détail d'une livraison : statut, historique, ETA, position livreur. */
    public function show(Request $request, string $livraison): JsonResponse
    {
        $liv = $this->findVisible($request, $livraison);

        return response()->json(['livraison' => $this->payload($liv, detail: true)]);
    }

    /** File des livraisons d'une boutique (commerçant). */
    public function indexForShop(Request $request, string $shop): JsonResponse
    {
        $boutique = $this->findBoutique($request, $shop);

        $statut = $request->query('statut');
        $livraisons = Livraison::query()
            ->whereHas('commande', fn ($q) => $q->where('boutique_id', $boutique->id))
            ->when($statut, fn ($q) => $q->where('statut', $statut))
            ->with(['livreur.utilisateur:id,nom,telephone', 'commande:id,numero,total,statut'])
            ->orderByDesc('cree_le')
            ->paginate(20);

        return response()->json([
            'livraisons' => $livraisons->getCollection()->map(fn ($l) => $this->payload($l)),
            'meta' => ['total' => $livraisons->total(), 'page' => $livraisons->currentPage()],
        ]);
    }

    /** Positions des livreurs des livraisons en cours de la boutique (RF-LIV-09). */
    public function mapForShop(Request $request, string $shop): JsonResponse
    {
        $boutique = $this->findBoutique($request, $shop);

        $livraisons = Livraison::query()
            ->whereHas('commande', fn ($q) => $q->where('boutique_id', $boutique->id))
            ->whereIn('statut', ['assignee', 'acceptee', 'en_route_retrait', 'colis_recupere', 'en_cours_livraison', 'arrive_destination'])
            ->with(['livreur.utilisateur:id,nom,telephone', 'commande:id,numero', 'adresse'])
            ->get();

        return response()->json([
            'livraisons' => $livraisons->map(function ($l) {
                $position = $l->livreur ? $this->service->dernierePosition($l->livreur) : null;
                $dest = null;
                if ($l->adresse_id) {
                    $row = DB::selectOne(
                        'SELECT ST_Y(position::geometry) AS lat, ST_X(position::geometry) AS lon FROM adresse WHERE id = ?',
                        [$l->adresse_id]
                    );
                    $dest = ($row && $row->lat !== null) ? ['latitude' => (float) $row->lat, 'longitude' => (float) $row->lon] : null;
                }

                return [
                    'id' => $l->id,
                    'numero_suivi' => $l->numero_suivi,
                    'statut' => $l->statut,
                    'commande_numero' => $l->commande?->numero,
                    'livreur' => $l->livreur ? [
                        'id' => $l->livreur->id,
                        'nom' => $l->livreur->utilisateur?->nom,
                        'telephone' => $l->livreur->utilisateur?->telephone,
                    ] : null,
                    'position' => $position,
                    'destination' => $dest ? $dest + [
                        'quartier' => $l->adresse?->quartier,
                        'ville' => $l->adresse?->ville,
                    ] : null,
                ];
            })->values(),
        ]);
    }

    /** Livraisons visibles par l'utilisateur connecté (client). */
    public function mine(Request $request): JsonResponse
    {
        $livraisons = Livraison::query()
            ->whereHas('commande', fn ($q) => $q->where('utilisateur_id', $request->user()->id))
            ->with(['livreur.utilisateur:id,nom,telephone', 'commande:id,numero,total,statut'])
            ->orderByDesc('cree_le')
            ->paginate(20);

        return response()->json([
            'livraisons' => $livraisons->getCollection()->map(fn ($l) => $this->payload($l)),
            'meta' => ['total' => $livraisons->total()],
        ]);
    }

    /** Attribution manuelle d'un livreur (commerçant/admin — RF-LIV-04). */
    public function assign(Request $request, string $livraison): JsonResponse
    {
        $liv = $this->findVisible($request, $livraison);
        $data = $request->validate(['livreur_id' => ['required', 'uuid']]);
        $livreur = Livreur::query()->findOrFail($data['livreur_id']);

        $liv = $this->service->assigner($liv, $livreur, $request->user());

        return response()->json(['livraison' => $this->payload($liv->fresh(), detail: true)]);
    }

    /** Attribution automatique : diffuse une offre 60 s aux livreurs dispo (RF-LIV-05). */
    public function sendOffers(Request $request, string $livraison): JsonResponse
    {
        $liv = $this->findVisible($request, $livraison);
        $duree = (int) $request->input('duree_secondes', 60);

        $offres = $this->service->envoyerOffres($liv, $duree, $request->user());

        return response()->json([
            'livraison' => $this->payload($liv->fresh(), detail: true),
            'offres' => count($offres),
            'expire_le' => $offres[0]->expire_le ?? null,
        ]);
    }

    /** Transition de statut pilotée par la boutique/admin (annulation, litige…). */
    public function transition(Request $request, string $livraison): JsonResponse
    {
        $liv = $this->findVisible($request, $livraison);
        $data = $request->validate([
            'statut' => ['required', 'string', 'max:30'],
            'commentaire' => ['nullable', 'string', 'max:500'],
        ]);

        $liv = $this->service->transition($liv, $data['statut'], $request->user(), $data['commentaire'] ?? null);

        return response()->json(['livraison' => $this->payload($liv->fresh(), detail: true)]);
    }

    /** Annulation par le client (uniquement si aucune offre/mission ne court). */
    public function cancel(Request $request, string $livraison): JsonResponse
    {
        $liv = $this->findVisible($request, $livraison);
        abort_unless($liv->commande?->utilisateur_id === $request->user()->id, 403);
        abort_unless(in_array($liv->statut, ['cree', 'en_attente_livreur'], true), 422, 'Livraison déjà en cours.');

        $liv = $this->service->transition($liv, 'annulee', $request->user(), 'Annulée par le client');

        return response()->json(['livraison' => $this->payload($liv->fresh(), detail: true)]);
    }

    /** Reprogrammation d'une livraison (RF-INC-03) : client, boutique ou admin. */
    public function reschedule(Request $request, string $livraison): JsonResponse
    {
        $liv = $this->findVisible($request, $livraison);
        $data = $request->validate([
            'creneau' => ['nullable', 'string', 'max:60'],
            'commentaire' => ['nullable', 'string', 'max:500'],
        ]);

        $liv = $this->service->reprogrammer($liv, $data['creneau'] ?? null, $data['commentaire'] ?? null, $request->user());

        return response()->json(['livraison' => $this->payload($liv->fresh(), detail: true)]);
    }

    /** Retour au commerçant (RF-INC-04) : livreur assigné, boutique ou admin. */
    public function returnToShop(Request $request, string $livraison): JsonResponse
    {
        $liv = $this->findVisible($request, $livraison);
        $data = $request->validate(['commentaire' => ['nullable', 'string', 'max:500']]);

        $liv = $this->service->retourner($liv, $data['commentaire'] ?? null, $request->user());

        return response()->json(['livraison' => $this->payload($liv->fresh(), detail: true)]);
    }

    /** Livreurs validés, pour l'attribution manuelle (RF-LIV-04). */
    public function couriers(): JsonResponse
    {
        $livreurs = Livreur::query()
            ->where('statut_validation', 'valide')
            ->with('utilisateur:id,nom,telephone')
            ->get()
            ->map(fn ($l) => [
                'id' => $l->id,
                'nom' => $l->utilisateur?->nom,
                'telephone' => $l->utilisateur?->telephone,
                'vehicule' => $l->vehicule,
                'plaque' => $l->plaque,
                'disponibilite' => $l->disponibilite?->etat ?? 'indisponible',
                'fiabilite' => $l->fiabilite(),
            ]);

        return response()->json(['livreurs' => $livreurs]);
    }

    /** Résolution d'une livraison visible pour l'utilisateur (client, boutique, admin). */
    private function findVisible(Request $request, string $id): Livraison
    {
        $liv = Livraison::query()
            ->with(['livreur.utilisateur:id,nom,telephone', 'commande.boutique.employes', 'commande.utilisateur:id,nom,telephone', 'adresse', 'offres.livreur.utilisateur:id,nom'])
            ->findOrFail($id);
        $user = $request->user();

        $ok = $liv->livreur?->utilisateur_id === $user->id
            || $liv->commande?->utilisateur_id === $user->id
            || ($liv->commande?->boutique && ($liv->commande->boutique->utilisateur_id === $user->id
                || $liv->commande->boutique->employes()->where('utilisateur_id', $user->id)->where('actif', true)->exists()))
            || $user->hasRole('administrateur') || $user->hasRole('gestionnaire');

        abort_unless($ok, 403, 'Accès refusé à cette livraison.');

        return $liv;
    }

    private function findBoutique(Request $request, string $id): Boutique
    {
        $boutique = Boutique::query()->findOrFail($id);
        $user = $request->user();
        $ok = $boutique->utilisateur_id === $user->id
            || $boutique->employes()->where('utilisateur_id', $user->id)->where('actif', true)->exists()
            || $user->hasRole('administrateur') || $user->hasRole('gestionnaire');
        abort_unless($ok, 403, 'Accès refusé à cette boutique.');

        return $boutique;
    }

    /** @return array<string, mixed> */
    private function payload(Livraison $l, bool $detail = false): array
    {
        $livreurUser = $l->livreur?->utilisateur;
        $p = [
            'id' => $l->id,
            'numero_suivi' => $l->numero_suivi,
            'statut' => $l->statut,
            'urgence' => $l->urgence,
            'creneau' => $l->creneau,
            'commande_id' => $l->commande_id,
            'commande_numero' => $l->commande?->numero,
            'adresse' => $l->adresse ? [
                'quartier' => $l->adresse->quartier,
                'ville' => $l->adresse->ville,
                'repere' => $l->adresse->repere,
            ] : null,
            'livreur' => $l->livreur ? [
                'id' => $l->livreur->id,
                'nom' => $livreurUser?->nom,
                'telephone' => $livreurUser?->telephone,
                'vehicule' => $l->livreur->vehicule,
                'plaque' => $l->livreur->plaque,
            ] : null,
            'cree_le' => $l->cree_le,
            'maj_le' => $l->maj_le,
        ];

        if ($detail) {
            $p['eta'] = $this->service->eta($l);
            $p['position_livreur'] = $l->livreur ? $this->service->dernierePosition($l->livreur) : null;
            $p['historique'] = $l->historique->map(fn ($h) => [
                'statut' => $h->statut,
                'date' => $h->date_statut ?? $h->cree_le,
                'commentaire' => $h->commentaire,
            ])->values();
            $p['offres'] = $l->offres->map(fn ($o) => [
                'id' => $o->id,
                'livreur_id' => $o->livreur_id,
                'livreur_nom' => $o->livreur?->utilisateur?->nom,
                'gain' => (int) $o->gain,
                'reponse' => $o->reponse,
                'expire_le' => $o->expire_le,
            ])->values();
        }

        return $p;
    }
}
