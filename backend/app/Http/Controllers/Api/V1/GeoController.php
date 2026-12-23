<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\GeoUnite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Référentiel géographique national : régions → localités. */
class GeoController extends Controller
{
    /** GET /geo/regions — les 5 régions avec compteurs. */
    public function regions(): JsonResponse
    {
        $regions = GeoUnite::query()->where('type', 'region')->where('actif', true)
            ->withCount(['enfants as nb_prefectures' => fn ($q) => $q->where('type', 'prefecture')])
            ->orderBy('nom')->get()
            ->map(fn ($r) => $this->payload($r) + ['nb_prefectures' => $r->nb_prefectures]);

        return response()->json(['regions' => $regions]);
    }

    /** GET /geo/tree?parent_id= — enfants directs d'une unité (ou racines si absent). */
    public function tree(Request $request): JsonResponse
    {
        $request->validate([
            'parent_id' => ['nullable', 'uuid'],
            'type' => ['nullable', Rule::in(GeoUnite::TYPES)],
        ]);

        $query = GeoUnite::query()->where('actif', true)->orderBy('nom');
        if ($request->filled('parent_id')) {
            $query->where('parent_id', $request->parent_id);
        } else {
            $query->whereNull('parent_id')->whereIn('type', ['region', 'ville']);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        return response()->json([
            'unites' => $query->limit(500)->get()->map(fn ($u) => $this->payload($u)),
        ]);
    }

    /** GET /geo/search?q=&type= — recherche par nom (insensible accents/casse). */
    public function search(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:120'],
            'type' => ['nullable', Rule::in(GeoUnite::TYPES)],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $norm = GeoUnite::normaliser($data['q']);
        $query = GeoUnite::query()->where('actif', true)
            ->where('nom_normalise', 'like', '%'.$norm.'%')
            ->orderBy('nom');
        if (! empty($data['type'])) {
            $query->where('type', $data['type']);
        }

        return response()->json([
            'resultats' => $query->limit($data['limit'] ?? 30)->get()
                ->map(fn ($u) => $this->payload($u) + ['parent' => $u->parent ? $this->payload($u->parent) : null]),
        ]);
    }

    /** GET /geo/{id} — fiche complète avec chemin hiérarchique. */
    public function show(string $id): JsonResponse
    {
        $u = GeoUnite::query()->with('parent.parent.parent')->findOrFail($id);
        $chemin = [];
        for ($n = $u->parent; $n; $n = $n->parent) {
            array_unshift($chemin, $this->payload($n));
        }

        return response()->json(['unite' => $this->payload($u) + ['chemin' => $chemin]]);
    }

    /** GET /geo/{id}/children — alias pratique de tree?parent_id. */
    public function children(string $id): JsonResponse
    {
        GeoUnite::query()->findOrFail($id);

        return $this->tree(new Request(['parent_id' => $id]));
    }

    /** GET /geo/coverage — rapport de couverture pour la recette. */
    public function coverage(): JsonResponse
    {
        $stats = GeoUnite::query()->where('actif', true)
            ->selectRaw('type, count(*) as total, count(*) filter (where geom is not null) as avec_geom, count(*) filter (where a_verifier) as a_verifier')
            ->groupBy('type')->get()->keyBy('type');

        return response()->json(['couverture' => $stats]);
    }

    private function payload(GeoUnite $u): array
    {
        return [
            'id' => $u->id,
            'type' => $u->type,
            'nom' => $u->nom,
            'nom_alt' => $u->nom_alt,
            'code' => $u->code,
            'parent_id' => $u->parent_id,
            'latitude' => $u->latitude,
            'longitude' => $u->longitude,
            'a_verifier' => $u->a_verifier,
        ];
    }
}
