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

        $contact = [
            'telephone' => config('services.support.telephone'),
            'email' => config('services.support.email'),
            'whatsapp' => config('services.support.whatsapp'),
            'note' => 'Support disponible aux horaires d\'ouverture des bureaux Pléchap.',
        ];
        $contact['canaux'] = array_keys(array_filter(
            ['telephone' => $contact['telephone'], 'email' => $contact['email'], 'whatsapp' => $contact['whatsapp']],
            fn ($v) => $v !== null && $v !== ''
        ));

        return response()->json([
            'faqs' => $pages,
            'contact' => $contact,
        ]);
    }

    /** GET /help/tutorials — tutoriels courts commerçant/livreur (RF-SUP-06). */
    public function tutorials(): JsonResponse
    {
        $pages = PageInformation::query()->orderBy('titre')->get()
            ->map(fn ($p) => [
                'slug' => $p->slug,
                'titre' => $p->titre,
                'contenu' => $p->contenu,
            ]);

        return response()->json(['tutoriels' => $pages]);
    }
}
