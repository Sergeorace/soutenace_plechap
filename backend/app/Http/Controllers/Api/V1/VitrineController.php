<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Banniere;
use App\Models\Boutique;
use App\Models\Categorie;
use App\Models\Livreur;
use App\Models\PageInformation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints publics de la vitrine (RF-VIT-01 à RF-VIT-05, RF-VIT-09).
 * Ne renvoie que des contenus visibles : boutiques actives, articles publiés.
 */
class VitrineController extends Controller
{
    /** GET /vitrine/home — accueil : bannières, catégories, articles et boutiques en vedette. */
    public function home(): JsonResponse
    {
        return response()->json([
            'bannieres' => Banniere::query()->where('active', true)->latest('cree_le')->get()
                ->map(fn ($b) => ['id' => $b->id, 'image_url' => $b->image_url, 'lien' => $b->lien, 'position' => $b->position]),
            'categories' => Categorie::query()->whereNull('parent_id')->orderBy('nom')->get()
                ->map(fn ($c) => ['id' => $c->id, 'nom' => $c->nom, 'slug' => $c->slug]),
            'articles' => $this->articlesVisibles()->with(['photos', 'boutique'])->withAvg('avis', 'note')->withCount('avis')->latest('cree_le')->limit(12)->get()
                ->map(fn ($a) => $this->articleResume($a)),
            'boutiques' => Boutique::query()->where('statut', 'active')->withCount('articles')->withAvg('avis', 'note')->withCount('avis')->latest('cree_le')->limit(8)->get()
                ->map(fn ($b) => $this->boutiqueResume($b)),
        ]);
    }

    /** GET /vitrine/articles — catalogue public paginé par curseur (RF-VIT-02/03). */
    public function articles(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'categorie_id' => ['nullable', 'uuid'],
            'boutique_id' => ['nullable', 'uuid'],
            'tri' => ['nullable', 'string', 'in:recent,prix_asc,prix_desc'],
        ]);

        $query = $this->articlesVisibles()->with(['photos', 'boutique', 'categorie'])->withAvg('avis', 'note')->withCount('avis');

        if (! empty($data['q'])) {
            $q = '%'.$data['q'].'%';
            $query->where(function (Builder $w) use ($q) {
                $w->where('titre', 'ilike', $q)->orWhere('description', 'ilike', $q);
            });
        }
        if (! empty($data['categorie_id'])) {
            $query->where('categorie_id', $data['categorie_id']);
        }
        if (! empty($data['boutique_id'])) {
            $query->where('boutique_id', $data['boutique_id']);
        }

        match ($data['tri'] ?? 'recent') {
            'prix_asc' => $query->orderBy('prix'),
            'prix_desc' => $query->orderByDesc('prix'),
            default => $query->latest('cree_le'),
        };

        return response()->json(
            $query->cursorPaginate(20)->through(fn ($a) => $this->articleResume($a))
        );
    }

    /** GET /vitrine/articles/{id} — fiche article publique (RF-VIT-04). */
    public function article(string $id): JsonResponse
    {
        $article = $this->articlesVisibles()
            ->with(['photos', 'variantes', 'categorie', 'boutique.horaires', 'boutique.parametres'])
            ->withAvg('avis', 'note')->withCount('avis')
            ->findOrFail($id);

        return response()->json([
            'article' => [
                'id' => $article->id,
                'titre' => $article->titre,
                'description' => $article->description,
                'prix' => $article->prix,
                'devise' => $article->devise,
                'etat' => $article->etat,
                'etat_produit' => $article->etat_produit,
                'taille_colis' => $article->taille_colis,
                'stock' => $article->stockEffectif(),
                'suivi_stock' => $article->suivi_stock,
                'photos' => $article->photos->map(fn ($p) => ['id' => $p->id, 'url' => $p->url, 'ordre' => $p->ordre]),
                'variantes' => $article->variantes->map(fn ($v) => [
                    'id' => $v->id, 'libelle' => $v->libelle, 'prix' => $v->prix,
                    'devise' => $v->devise, 'stock' => $v->stock,
                ]),
                'categorie' => $article->categorie ? [
                    'id' => $article->categorie->id, 'nom' => $article->categorie->nom, 'slug' => $article->categorie->slug,
                ] : null,
                'boutique' => $article->boutique ? $this->boutiqueResume($article->boutique, detail: true) : null,
                'note_moyenne' => $article->avis_avg_note !== null ? round((float) $article->avis_avg_note, 1) : null,
                'avis_count' => (int) ($article->avis_count ?? 0),
            ],
        ]);
    }

    /** GET /vitrine/boutiques — annuaire paginé (RF-VIT-05). */
    public function boutiques(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $query = Boutique::query()->where('statut', 'active')->withCount('articles')->withAvg('avis', 'note')->withCount('avis');
        if (! empty($data['q'])) {
            $query->where('nom', 'ilike', '%'.$data['q'].'%');
        }

        return response()->json(
            $query->orderBy('nom')->cursorPaginate(20)
                ->through(fn ($b) => $this->boutiqueResume($b))
        );
    }

    /** GET /vitrine/boutiques/{slug} — fiche boutique (RF-VIT-05). */
    public function boutique(string $slug): JsonResponse
    {
        $boutique = Boutique::query()->where('slug', $slug)->where('statut', 'active')
            ->with(['horaires', 'parametres'])->withAvg('avis', 'note')->withCount('avis')->firstOrFail();

        $articles = $this->articlesVisibles()
            ->where('boutique_id', $boutique->id)
            ->with('photos')->withAvg('avis', 'note')->withCount('avis')
            ->latest('cree_le')
            ->limit(50)
            ->get()
            ->map(fn ($a) => $this->articleResume($a));

        return response()->json([
            'boutique' => $this->boutiqueResume($boutique, detail: true) + [
                'description' => $boutique->description,
                'adresse_retrait' => $boutique->adresse_retrait,
                'horaires' => $boutique->horaires->map(fn ($h) => [
                    'jour' => $h->jour, 'ouverture' => $h->ouverture, 'fermeture' => $h->fermeture, 'ferme' => $h->ferme,
                ]),
                'parametres' => $boutique->parametres ? [
                    'seuil_livraison_offerte' => $boutique->parametres->seuil_livraison_offerte,
                    'moyens_paiement' => $boutique->parametres->moyens_paiement,
                ] : null,
                'articles' => $articles,
            ],
        ]);
    }

    /** GET /vitrine/categories — arborescence des catégories. */
    public function categories(): JsonResponse
    {
        return response()->json([
            'categories' => Categorie::query()->whereNull('supprime_le')->orderBy('nom')->get()
                ->map(fn ($c) => [
                    'id' => $c->id, 'nom' => $c->nom, 'slug' => $c->slug,
                    'parent_id' => $c->parent_id,
                ]),
        ]);
    }

    /** GET /vitrine/pages/{slug} — page d'information publique (RF-VIT-09). */
    public function page(string $slug): JsonResponse
    {
        $page = PageInformation::query()->where('slug', $slug)->firstOrFail();

        return response()->json([
            'page' => ['slug' => $page->slug, 'titre' => $page->titre, 'contenu' => $page->contenu],
        ]);
    }

    /**
     * GET /vitrine/couriers — livreurs disponibles et consentants (RF-VIT-06/07).
     * Jamais de téléphone ni de position exacte : uniquement prénom,
     * véhicule, note et nombre de courses.
     */
    public function couriers(): JsonResponse
    {
        $livreurs = Livreur::query()
            ->where('visible_vitrine', true)
            ->where('statut_validation', 'valide')
            ->whereHas('disponibilite', fn ($q) => $q->where('etat', 'disponible'))
            ->with(['utilisateur:id,nom,prenom', 'disponibilite'])
            ->withCount('livraisons')
            ->get()
            ->map(fn (Livreur $l) => [
                'id' => $l->id,
                'prenom' => $l->utilisateur?->prenom ?? $l->utilisateur?->nom,
                'vehicule' => $l->vehicule,
                'note_moyenne' => $l->note_moyenne !== null ? round((float) $l->note_moyenne, 1) : null,
                'courses' => (int) $l->livraisons_count,
                'disponible' => $l->disponibilite?->etat === 'disponible',
            ])
            ->values();

        return response()->json(['livreurs' => $livreurs]);
    }

    /** @return Builder<Article> */
    private function articlesVisibles(): Builder
    {
        return Article::query()
            ->where('etat', 'publie')
            ->whereHas('boutique', fn (Builder $b) => $b->where('statut', 'active'));
    }

    /** @return array<string, mixed> */
    private function articleResume(Article $a): array
    {
        return [
            'id' => $a->id,
            'titre' => $a->titre,
            'prix' => $a->prix,
            'devise' => $a->devise,
            'etat' => $a->etat,
            'etat_produit' => $a->etat_produit,
            'taille_colis' => $a->taille_colis,
            'stock' => $a->stock,
            'photo_url' => $a->photos->first()?->url,
            'categorie' => $a->categorie ? ['id' => $a->categorie->id, 'nom' => $a->categorie->nom] : null,
            'boutique' => $a->boutique ? [
                'id' => $a->boutique->id, 'nom' => $a->boutique->nom, 'slug' => $a->boutique->slug,
            ] : null,
            'note_moyenne' => $a->avis_avg_note !== null ? round((float) $a->avis_avg_note, 1) : null,
            'avis_count' => (int) ($a->avis_count ?? 0),
            'cree_le' => $a->cree_le,
        ];
    }

    /** @return array<string, mixed> */
    private function boutiqueResume(Boutique $b, bool $detail = false): array
    {
        return [
            'id' => $b->id,
            'nom' => $b->nom,
            'slug' => $b->slug,
            'logo_url' => $b->logo_url,
            'adresse_retrait' => $b->adresse_retrait,
            'statut' => $b->statut,
            'verifiee' => $b->statut === 'active', // RF-CNF-04 : badge boutique vérifiée
            'articles_count' => $b->articles_count ?? $b->articles()->count(),
            'note_moyenne' => $b->avis_avg_note !== null ? round((float) $b->avis_avg_note, 1) : null,
            'avis_count' => (int) ($b->avis_count ?? 0),
        ];
    }
}
