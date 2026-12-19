<?php

use App\Models\Article;
use App\Models\Boutique;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
| Page de suivi public d'une livraison (RF-SUI-01/02/05) — < 150 Ko,
| polling léger sur /api/v1/tracking/{numero} (Reverb viendra brancher
| le temps réel ; le polling reste le repli sans WebSocket).
*/
Route::get('/suivi/{numero}', function (string $numero) {
    abort_unless(preg_match('/^LV-\d{6}-\d{4}$/', $numero) === 1, 404);

    return view('suivi', ['numero' => $numero]);
});

/*
| Pages de partage Open Graph (RF-VIT-11) — aperçus article/boutique
| pour les liens postés sur WhatsApp/réseaux. HTML léger (< 150 Ko).
*/
Route::get('/partage/articles/{article}', function (string $article) {
    $modele = Article::query()
        ->where('id', $article)->where('etat', 'publie')
        ->with(['photos', 'boutique'])->firstOrFail();

    return view('partage.article', ['article' => $modele]);
});

Route::get('/partage/boutiques/{slug}', function (string $slug) {
    $boutique = Boutique::query()
        ->where('slug', $slug)->where('statut', 'active')->firstOrFail();

    return view('partage.boutique', ['boutique' => $boutique]);
});
