<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categorie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Gestion des catégories par l'administration (RF-ART-06).
 */
class CategorieController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'uuid', 'exists:categorie,id'],
        ]);

        $categorie = Categorie::query()->create([
            'nom' => $data['nom'],
            'slug' => $this->slugUnique(Str::slug($data['nom'])),
            'parent_id' => $data['parent_id'] ?? null,
        ]);

        return response()->json(['categorie' => $this->payload($categorie)], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $categorie = Categorie::query()->findOrFail($id);

        $data = $request->validate([
            'nom' => ['sometimes', 'string', 'max:120'],
            'parent_id' => ['nullable', 'uuid', 'exists:categorie,id', 'different:'.$id],
        ]);

        if (isset($data['nom'])) {
            $categorie->nom = $data['nom'];
            $categorie->slug = $this->slugUnique(Str::slug($data['nom']), $categorie->id);
        }
        if (array_key_exists('parent_id', $data)) {
            $categorie->parent_id = $data['parent_id'];
        }
        $categorie->save();

        return response()->json(['categorie' => $this->payload($categorie)]);
    }

    public function destroy(string $id): JsonResponse
    {
        $categorie = Categorie::query()->findOrFail($id);
        abort_if($categorie->articles()->exists(), 422, 'La catégorie contient des articles.');
        $categorie->softDelete();

        return response()->json(['message' => 'Catégorie supprimée.']);
    }

    private function slugUnique(string $base, ?string $exceptId = null): string
    {
        $slug = $base !== '' ? $base : 'categorie';
        $candidate = $slug;
        $i = 2;
        while (Categorie::query()->where('slug', $candidate)->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->exists()) {
            $candidate = $slug.'-'.$i++;
        }

        return $candidate;
    }

    /** @return array<string, mixed> */
    private function payload(Categorie $c): array
    {
        return ['id' => $c->id, 'nom' => $c->nom, 'slug' => $c->slug, 'parent_id' => $c->parent_id];
    }
}
