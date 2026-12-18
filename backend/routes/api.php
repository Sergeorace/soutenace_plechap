<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Pléchap v1
|--------------------------------------------------------------------------
| JWT Bearer (Sanctum, 15 min) + refresh token rotatif.
| En-tête Idempotency-Key exigé sur les créations sensibles.
*/

Route::prefix('v1')->group(function () {

    // --- Authentification OTP (RF-CPT-01, RF-CPT-09) ---
    Route::prefix('auth')->group(function () {
        Route::post('/otp/request', [AuthController::class, 'requestOtp'])
            ->middleware('throttle:10,1');
        Route::post('/otp/verify', [AuthController::class, 'verifyOtp'])
            ->middleware('throttle:20,1');
        Route::post('/refresh', [AuthController::class, 'refresh'])
            ->middleware('throttle:30,1');
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/user', fn ($request) => $request->user());
    });
});
