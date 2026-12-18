<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Avis;
use App\Models\Commande;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Évaluations clients : boutique, article, livraison (module EVA). */
class AvisController extends Controller
{
    /** Publie un avis (note 1–5) — boutique uniquement après livraison. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cible_type' => ['required', 'in:boutique,article,livraison'],
            'cible_id' => ['required', 'uuid'],
            'note' => ['required', 'integer', 'min:1', 'max:5'],
            'commentaire' => ['nullable', 'string', 'max:500'],
            'commande_id' => ['nullable', 'uuid'],
        ]);

        if ($data['cible_type'] === 'boutique') {
            $this->authorizeApresLivraison($request, $data['cible_id'], $data['commande_id'] ?? null);
        }

        $avis = Avis::query()->create([
            'note' => $data['note'],
            'commentaire' => $data['commentaire'] ?? null,
            'cible_type' => $data['cible_type'],
            'cible_id' => $data['cible_id'],
            'commande_id' => $data['commande_id'] ?? null,
            'utilisateur_id' => $request->user()->id,
            'date_avis' => now(),
        ]);

        return response()->json(['avis' => $this->payload($avis)], 201);
    }

    /** Avis publics d'une boutique (moyenne + liste). */
    public function forBoutique(string $id): JsonResponse
    {
        $avis = Avis::query()->where('cible_type', 'boutique')->where('cible_id', $id)
            ->with('utilisateur:id,nom')
            ->orderByDesc('date_avis')->limit(50)->get();

        return response()->json([
            'note_moyenne' => $avis->avg('note'),
            'nombre' => $avis->count(),
            'avis' => $avis->map(fn ($a) => $this->payload($a)),
        ]);
    }

    /** Un avis boutique n'est possible qu'après une commande livrée. */
    private function authorizeApresLivraison(Request $request, string $boutiqueId, ?string $commandeId): void
    {
        $user = $request->user();
        $query = Commande::query()
            ->where('boutique_id', $boutiqueId)
            ->where('utilisateur_id', $user->id)
            ->whereIn('statut', ['livree', 'cloturee']);
        if ($commandeId) {
            $query->whereKey($commandeId);
        }
        abort_unless($query->exists(), 422, 'Un avis boutique exige une commande livrée.');
    }

    /** @return array<string, mixed> */
    private function payload(Avis $a): array
    {
        return [
            'id' => $a->id,
            'note' => $a->note,
            'commentaire' => $a->commentaire,
            'cible_type' => $a->cible_type,
            'cible_id' => $a->cible_id,
            'auteur' => $a->utilisateur?->nom,
            'date_avis' => $a->date_avis,
        ];
    }
}
