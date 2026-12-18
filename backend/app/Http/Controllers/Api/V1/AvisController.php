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

        // RF-EVA-02 : achat vérifié — seuls les clients ayant reçu la commande
        // peuvent noter la boutique, l'article ou la livraison.
        $this->authorizeAchatVerifie($request, $data['cible_type'], $data['cible_id'], $data['commande_id'] ?? null);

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
        return $this->listing('boutique', $id);
    }

    /** Avis publics d'un article (moyenne + liste) — RF-EVA-03. */
    public function forArticle(string $id): JsonResponse
    {
        return $this->listing('article', $id);
    }

    /** Un avis n'est possible qu'après une commande livrée (achat vérifié). */
    private function authorizeAchatVerifie(Request $request, string $cibleType, string $cibleId, ?string $commandeId): void
    {
        $user = $request->user();
        $query = Commande::query()
            ->where('utilisateur_id', $user->id)
            ->whereIn('statut', ['livree', 'cloturee']);

        match ($cibleType) {
            'boutique' => $query->where('boutique_id', $cibleId),
            'article' => $query->whereHas('lignes', fn ($q) => $q->where('article_id', $cibleId)),
            'livraison' => $query->whereHas('livraison', fn ($q) => $q->whereKey($cibleId)),
            default => null,
        };
        if ($commandeId) {
            $query->whereKey($commandeId);
        }
        abort_unless($query->exists(), 422, 'Un avis exige une commande livrée (achat vérifié).');
    }

    /** File admin des avis (modération — RF-EVA-04). */
    public function adminIndex(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole('administrateur') || $request->user()->hasRole('gestionnaire'), 403);

        $avis = Avis::query()
            ->when($request->query('statut'), fn ($q, $s) => $q->where('statut', $s))
            ->with('utilisateur:id,nom,telephone')
            ->orderByDesc('date_avis')->paginate(30);

        return response()->json([
            'avis' => $avis->getCollection()->map(fn ($a) => $this->payload($a)),
            'meta' => ['total' => $avis->total()],
        ]);
    }

    /** Modération : publie / masque / signale un avis (RF-EVA-04). */
    public function adminUpdate(Request $request, string $id): JsonResponse
    {
        abort_unless($request->user()->hasRole('administrateur') || $request->user()->hasRole('gestionnaire'), 403);

        $avis = Avis::query()->findOrFail($id);
        $data = $request->validate(['statut' => ['required', 'in:publie,masque,signale']]);
        $avis->statut = $data['statut'];
        $avis->save();

        return response()->json(['avis' => $this->payload($avis->fresh())]);
    }

    /** @return array<string, mixed> */
    private function listing(string $cibleType, string $cibleId): JsonResponse
    {
        $avis = Avis::query()->where('cible_type', $cibleType)->where('cible_id', $cibleId)
            ->where('statut', 'publie')
            ->with('utilisateur:id,nom')
            ->orderByDesc('date_avis')->limit(50)->get();

        return response()->json([
            'note_moyenne' => $avis->avg('note'),
            'nombre' => $avis->count(),
            'avis' => $avis->map(fn ($a) => $this->payload($a)),
        ]);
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
            'achat_verifie' => $a->commande_id !== null,
            'statut' => $a->statut ?? 'publie',
            'date_avis' => $a->date_avis,
        ];
    }
}
