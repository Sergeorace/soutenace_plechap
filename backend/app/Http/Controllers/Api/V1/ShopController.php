<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Boutique;
use App\Models\EmployeBoutique;
use App\Models\HoraireBoutique;
use App\Models\ParametreBoutique;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Boutiques côté commerçant (RF-BOU-01/02/07, RF-CPT-05).
 */
class ShopController extends Controller
{
    /** POST /shops — création d'une boutique (statut en_attente, validation admin). */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'nom' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'adresse_retrait' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'horaires' => ['nullable', 'array', 'max:7'],
            'horaires.*.jour' => ['required', 'integer', 'between:0,6'],
            'horaires.*.ouverture' => ['nullable', 'date_format:H:i'],
            'horaires.*.fermeture' => ['nullable', 'date_format:H:i'],
            'horaires.*.ferme' => ['nullable', 'boolean'],
        ]);

        // « Devenir commerçant » : le rôle est accordé à la création de la boutique.
        $role = Role::query()->where('code', 'commercant')->first();
        if ($role && ! $user->hasRole('commercant')) {
            $user->roles()->syncWithoutDetaching([$role->id]);
        }

        $slug = $this->slugUnique(Str::slug($data['nom']));

        $boutique = Boutique::query()->create([
            'nom' => $data['nom'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'adresse_retrait' => $data['adresse_retrait'] ?? null,
            'statut' => 'en_attente',
            'utilisateur_id' => $user->id,
        ]);

        ParametreBoutique::query()->create(['boutique_id' => $boutique->id]);

        if (isset($data['latitude'], $data['longitude'])) {
            DB::statement(
                'UPDATE boutique SET position = ST_GeogFromText(?) WHERE id = ?',
                ["SRID=4326;POINT({$data['longitude']} {$data['latitude']})", $boutique->id]
            );
        }

        $this->syncHoraires($boutique, $data['horaires'] ?? []);

        return response()->json(['boutique' => $this->payload($boutique->fresh('horaires'))], 201);
    }

    /** GET /shops — boutiques de l'utilisateur (propriétaire ou employé). */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $ids = Boutique::query()->where('utilisateur_id', $user->id)->pluck('id');
        $employeIds = EmployeBoutique::query()->where('utilisateur_id', $user->id)->where('actif', true)->pluck('boutique_id');

        $boutiques = Boutique::query()->whereIn('id', $ids->merge($employeIds)->unique())
            ->with('horaires')->orderBy('nom')->get()
            ->map(fn ($b) => $this->payload($b));

        return response()->json(['boutiques' => $boutiques]);
    }

    /** GET /shops/{id} — détail pour le commerçant (ou admin). */
    public function show(Request $request, string $id): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $id);

        return response()->json(['boutique' => $this->payload($boutique->load('horaires', 'parametres'))]);
    }

    /** PATCH /shops/{id} — édition par le propriétaire. */
    public function update(Request $request, string $id): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $id);
        abort_unless($boutique->utilisateur_id === $request->user()->id, 403, 'Seul le propriétaire peut modifier la boutique.');

        $data = $request->validate([
            'nom' => ['sometimes', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'adresse_retrait' => ['nullable', 'string', 'max:255'],
            'logo_url' => ['nullable', 'string', 'max:512'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'horaires' => ['nullable', 'array', 'max:7'],
            'horaires.*.jour' => ['required', 'integer', 'between:0,6'],
            'horaires.*.ouverture' => ['nullable', 'date_format:H:i'],
            'horaires.*.fermeture' => ['nullable', 'date_format:H:i'],
            'horaires.*.ferme' => ['nullable', 'boolean'],
        ]);

        $fillable = ['nom', 'description', 'adresse_retrait', 'logo_url'];
        $boutique->fill(collect($data)->only($fillable)->all());
        if (isset($data['nom']) && $data['nom'] !== $boutique->getOriginal('nom')) {
            $boutique->slug = $this->slugUnique(Str::slug($data['nom']), $boutique->id);
        }
        $boutique->save();

        if (isset($data['latitude'], $data['longitude'])) {
            DB::statement(
                'UPDATE boutique SET position = ST_GeogFromText(?) WHERE id = ?',
                ["SRID=4326;POINT({$data['longitude']} {$data['latitude']})", $boutique->id]
            );
        }

        if (array_key_exists('horaires', $data)) {
            $this->syncHoraires($boutique, $data['horaires'] ?? []);
        }

        return response()->json(['boutique' => $this->payload($boutique->fresh('horaires', 'parametres'))]);
    }

    private function authorizeBoutique(Request $request, string $id): Boutique
    {
        $boutique = Boutique::query()->with('horaires')->findOrFail($id);
        $user = $request->user();

        $isOwner = $boutique->utilisateur_id === $user->id;
        $isEmployee = EmployeBoutique::query()
            ->where('boutique_id', $boutique->id)->where('utilisateur_id', $user->id)->where('actif', true)->exists();
        $isAdmin = $user->hasRole('administrateur') || $user->hasRole('gestionnaire');

        abort_unless($isOwner || $isEmployee || $isAdmin, 403, 'Accès refusé à cette boutique.');

        return $boutique;
    }

    /** @param  list<array{jour:int,ouverture?:?string,fermeture?:?string,ferme?:bool}>  $horaires */
    private function syncHoraires(Boutique $boutique, array $horaires): void
    {
        foreach ($horaires as $h) {
            HoraireBoutique::query()->updateOrCreate(
                ['boutique_id' => $boutique->id, 'jour' => $h['jour']],
                [
                    'ouverture' => $h['ouverture'] ?? null,
                    'fermeture' => $h['fermeture'] ?? null,
                    'ferme' => $h['ferme'] ?? false,
                ]
            );
        }
    }

    private function slugUnique(string $base, ?string $exceptId = null): string
    {
        $slug = $base !== '' ? $base : 'boutique';
        $candidate = $slug;
        $i = 2;
        while (Boutique::query()->where('slug', $candidate)->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->exists()) {
            $candidate = $slug.'-'.$i++;
        }

        return $candidate;
    }

    /** @return array<string, mixed> */
    private function payload(Boutique $b): array
    {
        return [
            'id' => $b->id,
            'nom' => $b->nom,
            'slug' => $b->slug,
            'description' => $b->description,
            'logo_url' => $b->logo_url,
            'adresse_retrait' => $b->adresse_retrait,
            'statut' => $b->statut,
            'horaires' => $b->relationLoaded('horaires')
                ? $b->horaires->map(fn ($h) => [
                    'jour' => $h->jour, 'ouverture' => $h->ouverture,
                    'fermeture' => $h->fermeture, 'ferme' => $h->ferme,
                ])->values()
                : [],
            'parametres' => $b->relationLoaded('parametres') && $b->parametres ? [
                'payeur_frais' => $b->parametres->payeur_frais,
                'seuil_livraison_offerte' => $b->parametres->seuil_livraison_offerte,
                'moyens_paiement' => $b->parametres->moyens_paiement,
            ] : null,
            'cree_le' => $b->cree_le,
        ];
    }
}
