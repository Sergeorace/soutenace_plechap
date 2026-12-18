<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\AuthorizesBoutique;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\MouvementStock;
use App\Models\PhotoArticle;
use App\Models\VarianteArticle;
use App\Services\Abonnement\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Catalogue côté commerçant : articles, variantes, photos, stock
 * (RF-ART-01 à RF-ART-04, RF-ART-10).
 */
class ArticleController extends Controller
{
    use AuthorizesBoutique;

    private const MAX_PHOTOS = 8;

    /** GET /shops/{shop}/articles — articles de la boutique (tous états). */
    public function index(Request $request, string $shop): JsonResponse
    {
        $this->authorizeBoutique($request, $shop);

        $data = $request->validate([
            'etat' => ['nullable', 'string', Rule::in(['brouillon', 'publie', 'masque', 'epuise', 'archive'])],
        ]);

        $articles = Article::query()->where('boutique_id', $shop)
            ->when($data['etat'] ?? null, fn ($q, $e) => $q->where('etat', $e))
            ->with(['photos', 'categorie:id,nom,slug'])
            ->withCount('variantes')
            ->orderByDesc('cree_le')
            ->paginate(20);

        return response()->json([
            'articles' => $articles->getCollection()->map(fn ($a) => $this->resume($a)),
            'meta' => ['current_page' => $articles->currentPage(), 'last_page' => $articles->lastPage(), 'total' => $articles->total()],
        ]);
    }

    /** POST /shops/{shop}/articles — création (RF-ART-01). */
    public function store(Request $request, string $shop): JsonResponse
    {
        $this->authorizeBoutique($request, $shop);

        $data = $this->validateArticle($request);
        $data['boutique_id'] = $shop;

        $article = Article::query()->create($data);

        return response()->json(['article' => $this->detail($article)], 201);
    }

    /** GET /articles/{id} — détail complet pour le commerçant. */
    public function show(Request $request, string $id): JsonResponse
    {
        $article = $this->findAuthorized($request, $id);

        return response()->json(['article' => $this->detail($article)]);
    }

    /** PATCH /articles/{id} — modification. */
    public function update(Request $request, string $id): JsonResponse
    {
        $article = $this->findAuthorized($request, $id);

        $data = $this->validateArticle($request, partial: true);
        $article->fill($data);
        $article->save();

        return response()->json(['article' => $this->detail($article->fresh())]);
    }

    /** PATCH /articles/{id}/state — changement d'état (RF-ART-04). */
    public function updateState(Request $request, string $id): JsonResponse
    {
        $article = $this->findAuthorized($request, $id);

        $data = $request->validate([
            'etat' => ['required', 'string', Rule::in(['brouillon', 'publie', 'masque', 'epuise', 'archive'])],
        ]);

        if ($data['etat'] === 'publie') {
            abort_unless($article->boutique->statut === 'active', 422, 'La boutique doit être active pour publier un article.');
            abort_if(
                $article->suivi_stock && $article->stockEffectif() === 0,
                422,
                'Article épuisé : impossible de publier.'
            );
            // RF-ABO-09 : plafond d'articles de l'offre d'abonnement du commerçant.
            if ($article->etat !== 'publie' && $article->boutique->utilisateur) {
                $limite = app(SubscriptionService::class)
                    ->limiteArticles($article->boutique->utilisateur);
                if ($limite !== null) {
                    $publies = Article::query()->where('boutique_id', $article->boutique_id)
                        ->whereIn('etat', ['publie', 'epuise'])->count();
                    abort_if($publies >= $limite, 422, "Limite de {$limite} articles publiés atteinte (offre d'abonnement).");
                }
            }
        }

        $article->etat = $data['etat'];
        $article->save();

        return response()->json(['article' => ['id' => $article->id, 'etat' => $article->etat]]);
    }

    /** DELETE /articles/{id} — suppression logique. */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $article = $this->findAuthorized($request, $id);
        $article->etat = 'archive';
        $article->save();
        $article->softDelete();

        return response()->json(['message' => 'Article archivé.']);
    }

    /** POST /articles/{id}/photos — upload d'images (max 8, RF-ART-01/05). */
    public function addPhotos(Request $request, string $id): JsonResponse
    {
        $article = $this->findAuthorized($request, $id);

        $data = $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $current = $article->photos()->count();
        abort_if($current + count($data['photos']) > self::MAX_PHOTOS, 422, 'Maximum '.self::MAX_PHOTOS.' photos par article.');

        $ordre = (int) $article->photos()->max('ordre') + 1;
        $created = [];

        foreach ($data['photos'] as $file) {
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $path = "articles/{$article->id}/".Str::uuid().".{$ext}";
            Storage::disk('s3')->put($path, file_get_contents($file->getRealPath()), 'public');

            $photo = PhotoArticle::query()->create([
                'article_id' => $article->id,
                'url' => Storage::disk('s3')->url($path),
                'ordre' => $ordre++,
            ]);
            $created[] = ['id' => $photo->id, 'url' => $photo->url, 'ordre' => $photo->ordre];
        }

        return response()->json(['photos' => $created], 201);
    }

    /** DELETE /articles/{id}/photos/{photo} */
    public function deletePhoto(Request $request, string $id, string $photo): JsonResponse
    {
        $article = $this->findAuthorized($request, $id);
        $photo = $article->photos()->whereKey($photo)->firstOrFail();
        $photo->delete();

        return response()->json(['message' => 'Photo supprimée.']);
    }

    /** PATCH /photos/{photo}/ordre — réordonnancement {ordre}. */
    public function reorderPhotos(Request $request, string $id): JsonResponse
    {
        $article = $this->findAuthorized($request, $id);

        $data = $request->validate([
            'ordres' => ['required', 'array'],
            'ordres.*.id' => ['required', 'uuid', 'exists:photo_article,id'],
            'ordres.*.ordre' => ['required', 'integer', 'min:0'],
        ]);

        foreach ($data['ordres'] as $o) {
            $article->photos()->whereKey($o['id'])->update(['ordre' => $o['ordre']]);
        }

        return response()->json(['message' => 'Ordre mis à jour.']);
    }

    /** POST /articles/{id}/variants — variante (RF-ART-02). */
    public function addVariant(Request $request, string $id): JsonResponse
    {
        $article = $this->findAuthorized($request, $id);

        $data = $request->validate([
            'libelle' => ['required', 'string', 'max:120'],
            'prix' => ['required', 'integer', 'min:0'],
            'stock' => ['nullable', 'integer', 'min:0'],
        ]);

        $variant = $article->variantes()->create($data + ['devise' => 'XOF']);

        return response()->json(['variante' => $this->variantPayload($variant)], 201);
    }

    /** PATCH /variants/{id} */
    public function updateVariant(Request $request, string $id): JsonResponse
    {
        $variant = VarianteArticle::query()->with('article.boutique')->findOrFail($id);
        $this->authorizeBoutique($request, $variant->article->boutique_id);

        $data = $request->validate([
            'libelle' => ['sometimes', 'string', 'max:120'],
            'prix' => ['sometimes', 'integer', 'min:0'],
            'stock' => ['nullable', 'integer', 'min:0'],
        ]);

        $variant->fill($data);
        $variant->save();

        return response()->json(['variante' => $this->variantPayload($variant)]);
    }

    /** DELETE /variants/{id} */
    public function deleteVariant(Request $request, string $id): JsonResponse
    {
        $variant = VarianteArticle::query()->with('article.boutique')->findOrFail($id);
        $this->authorizeBoutique($request, $variant->article->boutique_id);
        $variant->softDelete();

        return response()->json(['message' => 'Variante supprimée.']);
    }

    /** PATCH /articles/{id}/stock — entrée/sortie/ajustement + mouvement (RF-ART-03/10). */
    public function updateStock(Request $request, string $id): JsonResponse
    {
        $article = $this->findAuthorized($request, $id);

        $data = $request->validate([
            'type' => ['required', 'string', Rule::in(['entree', 'sortie', 'ajustement'])],
            'quantite' => ['required', 'integer', 'min:0'],
            'motif' => ['nullable', 'string', 'max:255'],
        ]);

        $result = DB::transaction(function () use ($article, $data, $request) {
            $article = Article::query()->whereKey($article->id)->lockForUpdate()->firstOrFail();
            $actuel = $article->stock ?? 0;

            $nouveau = match ($data['type']) {
                'entree' => $actuel + $data['quantite'],
                'sortie' => $actuel - $data['quantite'],
                'ajustement' => $data['quantite'],
            };

            abort_if($nouveau < 0, 422, 'Stock insuffisant pour cette sortie.');

            $article->stock = $nouveau;
            // RF-ART-03 : épuisé à zéro, repasse publié au réassort.
            if ($article->suivi_stock) {
                if ($nouveau === 0 && $article->etat === 'publie') {
                    $article->etat = 'epuise';
                } elseif ($nouveau > 0 && $article->etat === 'epuise') {
                    $article->etat = 'publie';
                }
            }
            $article->save();

            MouvementStock::query()->create([
                'type' => $data['type'],
                'quantite' => $data['type'] === 'ajustement' ? $nouveau - $actuel : ($data['type'] === 'entree' ? $data['quantite'] : -$data['quantite']),
                'article_id' => $article->id,
                'auteur_id' => $request->user()->id,
                'motif' => $data['motif'] ?? null,
                'date_mvt' => now(),
            ]);

            return $article;
        });

        return response()->json([
            'article' => ['id' => $result->id, 'stock' => $result->stock, 'etat' => $result->etat],
        ]);
    }

    /** GET /articles/{id}/stock-movements — historique (RF-ART-10). */
    public function stockMovements(Request $request, string $id): JsonResponse
    {
        $article = $this->findAuthorized($request, $id);

        $mouvements = $article->mouvements()->limit(100)->get()
            ->map(fn ($m) => [
                'id' => $m->id, 'type' => $m->type, 'quantite' => $m->quantite,
                'motif' => $m->motif, 'date_mvt' => $m->date_mvt,
            ]);

        return response()->json(['mouvements' => $mouvements]);
    }

    private function findAuthorized(Request $request, string $id): Article
    {
        $article = Article::query()->with('boutique')->findOrFail($id);
        $this->authorizeBoutique($request, $article->boutique_id);

        return $article;
    }

    /** @return array<string, mixed> */
    private function validateArticle(Request $request, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'titre' => [$req, 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'prix' => [$req, 'integer', 'min:0'],
            'devise' => ['nullable', 'string', 'size:3'],
            'etat_produit' => ['nullable', 'string', Rule::in(['neuf', 'occasion'])],
            'taille_colis' => ['nullable', 'string', Rule::in(['petit', 'moyen', 'volumineux', 'fragile'])],
            'stock' => ['nullable', 'integer', 'min:0'],
            'suivi_stock' => ['nullable', 'boolean'],
            'categorie_id' => [$req, 'uuid', 'exists:categorie,id'],
        ]);
    }

    /** @return array<string, mixed> */
    private function resume(Article $a): array
    {
        return [
            'id' => $a->id,
            'titre' => $a->titre,
            'prix' => $a->prix,
            'devise' => $a->devise,
            'etat' => $a->etat,
            'stock' => $a->stock,
            'photo_url' => $a->photos->first()?->url,
            'categorie' => $a->categorie ? ['id' => $a->categorie->id, 'nom' => $a->categorie->nom] : null,
            'variantes_count' => $a->variantes_count ?? $a->variantes()->count(),
            'cree_le' => $a->cree_le,
        ];
    }

    /** @return array<string, mixed> */
    private function detail(Article $a): array
    {
        $a->loadMissing(['photos', 'variantes', 'categorie', 'mouvements' => fn ($q) => $q->limit(20)]);

        return $this->resume($a) + [
            'description' => $a->description,
            'etat_produit' => $a->etat_produit,
            'taille_colis' => $a->taille_colis,
            'suivi_stock' => $a->suivi_stock,
            'photos' => $a->photos->map(fn ($p) => ['id' => $p->id, 'url' => $p->url, 'ordre' => $p->ordre]),
            'variantes' => $a->variantes->map(fn ($v) => $this->variantPayload($v)),
            'derniers_mouvements' => $a->mouvements->map(fn ($m) => [
                'id' => $m->id, 'type' => $m->type, 'quantite' => $m->quantite,
                'motif' => $m->motif, 'date_mvt' => $m->date_mvt,
            ]),
        ];
    }

    /** @return array<string, mixed> */
    private function variantPayload(VarianteArticle $v): array
    {
        return [
            'id' => $v->id, 'libelle' => $v->libelle, 'prix' => $v->prix,
            'devise' => $v->devise, 'stock' => $v->stock,
        ];
    }
}
