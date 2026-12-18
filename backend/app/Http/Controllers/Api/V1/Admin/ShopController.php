<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Boutique;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Validation des boutiques par l'administration (RF-BOU-02).
 */
class ShopController extends Controller
{
    /** GET /admin/shops?statut=en_attente — file de validation. */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'statut' => ['nullable', 'string', Rule::in(['en_attente', 'active', 'suspendue', 'fermee_temporairement', 'rejetee', 'fermee'])],
        ]);

        $boutiques = Boutique::query()
            ->when($data['statut'] ?? null, fn ($q, $s) => $q->where('statut', $s))
            ->with('utilisateur:id,telephone,nom,prenom')
            ->orderBy('cree_le')
            ->paginate(20);

        return response()->json([
            'boutiques' => $boutiques->getCollection()->map(fn ($b) => [
                'id' => $b->id,
                'nom' => $b->nom,
                'slug' => $b->slug,
                'description' => $b->description,
                'adresse_retrait' => $b->adresse_retrait,
                'statut' => $b->statut,
                'proprietaire' => $b->utilisateur ? [
                    'id' => $b->utilisateur->id,
                    'telephone' => $b->utilisateur->telephone,
                    'nom' => $b->utilisateur->nom,
                    'prenom' => $b->utilisateur->prenom,
                ] : null,
                'cree_le' => $b->cree_le,
            ]),
            'meta' => ['current_page' => $boutiques->currentPage(), 'last_page' => $boutiques->lastPage(), 'total' => $boutiques->total()],
        ]);
    }

    /** PATCH /admin/shops/{id}/statut — active, rejette ou suspend une boutique. */
    public function updateStatut(Request $request, string $id): JsonResponse
    {
        $boutique = Boutique::query()->findOrFail($id);

        $data = $request->validate([
            'statut' => ['required', 'string', Rule::in(['active', 'rejetee', 'suspendue', 'fermee_temporairement', 'fermee'])],
        ]);

        $boutique->statut = $data['statut'];
        $boutique->save();

        return response()->json([
            'boutique' => ['id' => $boutique->id, 'statut' => $boutique->statut],
        ]);
    }
}
