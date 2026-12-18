<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Adresse;
use App\Models\LignePanier;
use App\Services\Commande\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Panier persistant, invité (jeton X-Guest-Token) ou compte (RF-CMD-01).
 */
class CartController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    /** GET /cart — contenu du panier courant. */
    public function show(Request $request): JsonResponse
    {
        $panier = $this->orders->resolvePanier($request->user('sanctum'), $this->guestToken($request));

        return response()->json(['panier' => $this->payload($panier->fresh('lignes.article.photos', 'lignes.article.boutique', 'lignes.variante'))]);
    }

    /** POST /cart/items — ajout {article_id, variante_article_id?, quantite?}. */
    public function addItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'article_id' => ['required', 'uuid', 'exists:article,id'],
            'variante_article_id' => ['nullable', 'uuid', 'exists:variante_article,id'],
            'quantite' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $panier = $this->orders->resolvePanier($request->user('sanctum'), $this->guestToken($request));
        $ligne = $this->orders->addLigne(
            $panier,
            $data['article_id'],
            $data['variante_article_id'] ?? null,
            $data['quantite'] ?? 1,
        );

        return response()->json(['ligne' => $this->lignePayload($ligne->fresh(['article.photos', 'article.boutique', 'variante']))], 201);
    }

    /** PATCH /cart/items/{id} — {quantite} (0 = suppression). */
    public function updateItem(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'quantite' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $panier = $this->orders->resolvePanier($request->user('sanctum'), $this->guestToken($request));
        $ligne = $panier->lignes()->findOrFail($id);

        if ($data['quantite'] === 0) {
            $ligne->delete();

            return response()->json(['message' => 'Article retiré du panier.']);
        }

        $ligne->quantite = $data['quantite'];
        $ligne->save();

        return response()->json(['ligne' => $this->lignePayload($ligne->fresh(['article.photos', 'article.boutique', 'variante']))]);
    }

    /** DELETE /cart/items/{id} */
    public function removeItem(Request $request, string $id): JsonResponse
    {
        $panier = $this->orders->resolvePanier($request->user('sanctum'), $this->guestToken($request));
        $panier->lignes()->whereKey($id)->firstOrFail()->delete();

        return response()->json(['message' => 'Article retiré du panier.']);
    }

    /** DELETE /cart — vide le panier. */
    public function clear(Request $request): JsonResponse
    {
        $panier = $this->orders->resolvePanier($request->user('sanctum'), $this->guestToken($request));
        $panier->lignes()->delete();

        return response()->json(['message' => 'Panier vidé.']);
    }

    /** GET /cart/quote — devis frais de livraison (RF-CMD-04). */
    public function quote(Request $request): JsonResponse
    {
        $data = $request->validate([
            'adresse_id' => ['nullable', 'uuid'],
            'adresse' => ['nullable', 'array'],
            'urgence' => ['nullable', 'string', Rule::in(['standard', 'urgent'])],
        ]);

        $panier = $this->orders->resolvePanier($request->user('sanctum'), $this->guestToken($request));

        $adresse = null;
        if (! empty($data['adresse_id'])) {
            $adresse = Adresse::query()->findOrFail($data['adresse_id']);
        } elseif (! empty($data['adresse'])) {
            $adresse = $this->orders->creerAdresse($data['adresse'], $request->user('sanctum'));
        }

        return response()->json([
            'devis' => $this->orders->devis($panier, $adresse, $data['urgence'] ?? 'standard'),
        ]);
    }

    private function guestToken(Request $request): ?string
    {
        $token = $request->header('X-Guest-Token');

        return is_string($token) && $token !== '' ? $token : null;
    }

    /** @return array<string, mixed> */
    private function payload($panier): array
    {
        $lignes = $panier->lignes;
        $total = $lignes->sum(fn (LignePanier $l) => ($l->variante?->prix ?? $l->article->prix) * $l->quantite);

        return [
            'id' => $panier->id,
            'invites' => $panier->jeton_invite,
            'nb_articles' => $lignes->count(),
            'total' => $total,
            'devise' => 'XOF',
            'lignes' => $lignes->map(fn (LignePanier $l) => $this->lignePayload($l))->values(),
        ];
    }

    /** @return array<string, mixed> */
    private function lignePayload(LignePanier $l): array
    {
        $prix = $l->variante?->prix ?? $l->article->prix;

        return [
            'id' => $l->id,
            'quantite' => $l->quantite,
            'prix_unitaire' => $prix,
            'total' => $prix * $l->quantite,
            'article' => $l->article ? [
                'id' => $l->article->id,
                'titre' => $l->article->titre,
                'photo_url' => $l->article->photos->first()?->url,
                'etat' => $l->article->etat,
            ] : null,
            'variante' => $l->variante ? [
                'id' => $l->variante->id,
                'libelle' => $l->variante->libelle,
            ] : null,
            'boutique' => $l->article?->boutique ? [
                'id' => $l->article->boutique->id,
                'nom' => $l->article->boutique->nom,
                'slug' => $l->article->boutique->slug,
            ] : null,
        ];
    }
}
