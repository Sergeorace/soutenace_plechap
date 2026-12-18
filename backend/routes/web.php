<?php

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
