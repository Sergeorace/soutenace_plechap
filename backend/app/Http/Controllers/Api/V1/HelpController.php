<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PageInformation;
use Illuminate\Http\JsonResponse;

/** Centre d'aide : FAQ et pages d'information (RF-SUP-01, RF-SUP-03). */
class HelpController extends Controller
{
    /** FAQ publiques : pages d'information (seedées) + contact support. */
    public function faqs(): JsonResponse
    {
        $pages = PageInformation::query()->orderBy('titre')->get()
            ->map(fn ($p) => ['slug' => $p->slug, 'titre' => $p->titre]);

        return response()->json([
            'faqs' => $pages,
            'contact' => [
                'canaux' => ['whatsapp', 'telephone', 'email'],
                'note' => 'Support disponible aux horaires d\'ouverture des bureaux Pléchap.',
            ],
        ]);
    }
}
