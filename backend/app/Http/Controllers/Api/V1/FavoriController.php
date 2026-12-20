<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Favori;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Favoris du client (RF-CMD-11). */
class FavoriController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $favoris = Favori::query()
            ->where('utilisateur_id', $request->user()->id)
            ->with(['article.photos', 'article.boutique:id,nom,slug'])
            ->latest('ajoute_le')
            ->get()
            ->map(fn ($f) => [
                'id' => $f->id,
                'article' => $f->article ? [
                    'id' => $f->article->id,
                    'titre' => $f->article->titre,
                    'prix' => $f->article->prix,
                    'etat' => $f->article->etat,
                    'photo' => $f->article->photos->first()?->url,
                    'boutique' => $f->article->boutique ? [
                        'id' => $f->article->boutique->id,
                        'nom' => $f->article->boutique->nom,
                        'slug' => $f->article->boutique->slug,
                    ] : null,
                ] : null,
            ])
            ->values();

        return response()->json(['favoris' => $favoris]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'article_id' => ['required', 'uuid', 'exists:article,id'],
        ]);

        $favori = Favori::query()->firstOrCreate([
            'utilisateur_id' => $request->user()->id,
            'article_id' => $data['article_id'],
        ]);

        return response()->json(['favori' => ['id' => $favori->id]], 201);
    }

    public function destroy(Request $request, string $articleId): JsonResponse
    {
        Favori::query()
            ->where('utilisateur_id', $request->user()->id)
            ->where('article_id', $articleId)
            ->delete();

        return response()->json(['supprime' => true]);
    }
}
