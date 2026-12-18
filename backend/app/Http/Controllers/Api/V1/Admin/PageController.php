<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageInformation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Gestion des pages d'information par l'administration (RF-VIT-09).
 */
class PageController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'pages' => PageInformation::query()->orderBy('titre')->get()
                ->map(fn ($p) => ['id' => $p->id, 'slug' => $p->slug, 'titre' => $p->titre, 'cree_le' => $p->cree_le]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/'],
            'titre' => ['required', 'string', 'max:200'],
            'contenu' => ['required', 'string', 'max:50000'],
        ]);

        $page = PageInformation::query()->create($data + ['utilisateur_id' => $request->user()->id]);

        return response()->json(['page' => $this->payload($page)], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $page = PageInformation::query()->findOrFail($id);

        $data = $request->validate([
            'slug' => ['sometimes', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/', 'unique:page_information,slug,'.$page->id],
            'titre' => ['sometimes', 'string', 'max:200'],
            'contenu' => ['sometimes', 'string', 'max:50000'],
        ]);

        $page->fill($data);
        $page->save();

        return response()->json(['page' => $this->payload($page)]);
    }

    public function destroy(string $id): JsonResponse
    {
        PageInformation::query()->findOrFail($id)->delete();

        return response()->json(['message' => 'Page supprimée.']);
    }

    /** @return array<string, mixed> */
    private function payload(PageInformation $p): array
    {
        return ['id' => $p->id, 'slug' => $p->slug, 'titre' => $p->titre, 'contenu' => $p->contenu];
    }
}
