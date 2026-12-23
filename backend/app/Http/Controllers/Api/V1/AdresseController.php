<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Adresse;
use App\Models\RepereLieu;
use App\Models\Zone;
use App\Services\Commande\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Carnet d'adresses du compte (RF-ADR-01/04/08).
 */
class AdresseController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    /** GET /addresses — carnet du compte. */
    public function index(Request $request): JsonResponse
    {
        $adresses = Adresse::query()
            ->where('utilisateur_id', $request->user()->id)
            ->with('zone:id,nom,code_lieu')
            ->orderByDesc('principale')
            ->orderBy('cree_le')
            ->get();

        return response()->json(['adresses' => $adresses->map(fn ($a) => $this->payload($a))]);
    }

    /** POST /addresses — nouvelle adresse (3 niveaux : quartier/repère/précisions). */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validateData($request);
        $adresse = $this->orders->creerAdresse($data, $request->user());

        // Si « principale », dé-prioriser les autres.
        if ($adresse->principale) {
            Adresse::query()
                ->where('utilisateur_id', $request->user()->id)
                ->whereKeyNot($adresse->id)
                ->update(['principale' => false]);
        }

        return response()->json(['adresse' => $this->payload($adresse->load('zone'))], 201);
    }

    /** PATCH /addresses/{id} */
    public function update(Request $request, string $id): JsonResponse
    {
        $adresse = $this->findOwned($request, $id);
        $data = $this->validateData($request, partial: true);

        $adresse->fill(collect($data)->except(['latitude', 'longitude', 'zone_id'])->toArray());
        $adresse->save();

        if (isset($data['zone_id'])) {
            $adresse->zone_id = $data['zone_id'];
            $adresse->save();
        }
        if (isset($data['latitude'], $data['longitude'])) {
            DB::statement(
                'UPDATE adresse SET position = ST_GeogFromText(?) WHERE id = ?',
                ["SRID=4326;POINT({$data['longitude']} {$data['latitude']})", $adresse->id]
            );
            $adresse->zone_id = $this->orders->zoneDepuisPosition((float) $data['latitude'], (float) $data['longitude']) ?? $adresse->zone_id;
            $adresse->save();
        }
        if ($adresse->principale) {
            Adresse::query()->where('utilisateur_id', $request->user()->id)->whereKeyNot($adresse->id)->update(['principale' => false]);
        }

        return response()->json(['adresse' => $this->payload($adresse->load('zone'))]);
    }

    /** DELETE /addresses/{id} */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->findOwned($request, $id)->delete();

        return response()->json(['message' => 'Adresse supprimée.']);
    }

    /** GET /zones — zones de livraison pour l'autocomplétion (RF-ADR-02). */
    public function zones(): JsonResponse
    {
        return response()->json([
            'zones' => Zone::query()->whereNull('supprime_le')->get(['id', 'nom', 'code_lieu']),
        ]);
    }

    /** GET /addresses/suggestions — repères connus + adresses du compte (RF-ADR-08). */
    public function suggestions(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        abort_if(mb_strlen($q) < 2, 422, 'La recherche doit contenir au moins 2 caractères.');

        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';

        // Repères de lieux répertoriés (table repere_lieu).
        $reperes = RepereLieu::query()
            ->where('nom', 'ilike', $like)
            ->with('zone:id,nom')
            ->limit(8)
            ->get()
            ->map(fn ($r) => [
                'type' => 'repere',
                'id' => $r->id,
                'nom' => $r->nom,
                'type_lieu' => $r->type,
                'zone' => $r->zone?->nom,
            ]);

        // Quartiers / repères déjà saisis par le compte.
        $connues = Adresse::query()
            ->where('utilisateur_id', $request->user()->id)
            ->where(function ($w) use ($like) {
                $w->where('quartier', 'ilike', $like)
                    ->orWhere('repere', 'ilike', $like)
                    ->orWhere('libelle', 'ilike', $like);
            })
            ->limit(5)
            ->get()
            ->map(fn ($a) => [
                'type' => 'adresse',
                'id' => $a->id,
                'nom' => $a->libelle ?? $a->repere ?? $a->quartier,
                'quartier' => $a->quartier,
                'repere' => $a->repere,
            ]);

        return response()->json(['suggestions' => $reperes->concat($connues)->values()]);
    }

    /** @return array<string, mixed> */
    private function validateData(Request $request, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'libelle' => ['nullable', 'string', 'max:60'],
            'quartier' => ['nullable', 'string', 'max:120'],
            'ville' => ['nullable', 'string', 'max:120'],
            'repere' => ['nullable', 'string', 'max:255'],
            'precisions' => ['nullable', 'string', 'max:1000'],
            'code_lieu' => ['nullable', 'string', 'max:60'],
            'zone_id' => ['nullable', 'uuid', 'exists:zone,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'principale' => ['nullable', 'boolean'],
            'geo_unite_id' => ['nullable', 'uuid', 'exists:geo_unite,id'],
        ]);
    }

    private function findOwned(Request $request, string $id): Adresse
    {
        $adresse = Adresse::query()->findOrFail($id);
        abort_unless($adresse->utilisateur_id === $request->user()->id, 403, 'Accès refusé.');

        return $adresse;
    }

    /** @return array<string, mixed> */
    private function payload(Adresse $a): array
    {
        return [
            'id' => $a->id,
            'libelle' => $a->libelle,
            'quartier' => $a->quartier,
            'ville' => $a->ville,
            'repere' => $a->repere,
            'precisions' => $a->precisions,
            'code_lieu' => $a->code_lieu,
            'zone' => $a->zone ? ['id' => $a->zone->id, 'nom' => $a->zone->nom] : null,
            'principale' => (bool) $a->principale,
            'geo_unite' => $a->geoUnite ? [
                'id' => $a->geoUnite->id,
                'type' => $a->geoUnite->type,
                'nom' => $a->geoUnite->nom,
            ] : null,
        ];
    }
}
