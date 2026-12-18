<?php

use App\Http\Controllers\Api\V1\Admin\CategorieController as AdminCategorieController;
use App\Http\Controllers\Api\V1\Admin\PageController as AdminPageController;
use App\Http\Controllers\Api\V1\Admin\ShopController as AdminShopController;
use App\Http\Controllers\Api\V1\ArticleController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\ShopController;
use App\Http\Controllers\Api\V1\UploadController;
use App\Http\Controllers\Api\V1\VitrineController;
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

    // --- Vitrine publique (RF-VIT-01 à 05, 09) ---
    Route::prefix('vitrine')->group(function () {
        Route::get('/home', [VitrineController::class, 'home']);
        Route::get('/articles', [VitrineController::class, 'articles']);
        Route::get('/articles/{id}', [VitrineController::class, 'article']);
        Route::get('/boutiques', [VitrineController::class, 'boutiques']);
        Route::get('/boutiques/{slug}', [VitrineController::class, 'boutique']);
        Route::get('/categories', [VitrineController::class, 'categories']);
        Route::get('/pages/{slug}', [VitrineController::class, 'page']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        // --- Compte (RF-CPT-02, RF-CPT-07) ---
        Route::get('/me', [AuthController::class, 'me']);
        Route::patch('/me', [MeController::class, 'update']);
        Route::get('/me/roles', [MeController::class, 'roles']);

        // --- Uploads (RF-ART-05) ---
        Route::post('/uploads', [UploadController::class, 'store']);

        // --- Boutiques commerçant (RF-BOU-01/02/07, RF-CPT-05) ---
        Route::get('/shops', [ShopController::class, 'index']);
        Route::post('/shops', [ShopController::class, 'store']);
        Route::get('/shops/{id}', [ShopController::class, 'show']);
        Route::patch('/shops/{id}', [ShopController::class, 'update']);

        // --- Catalogue commerçant (RF-ART-01 à 04, 10) ---
        Route::get('/shops/{shop}/articles', [ArticleController::class, 'index']);
        Route::post('/shops/{shop}/articles', [ArticleController::class, 'store']);
        Route::get('/articles/{id}', [ArticleController::class, 'show']);
        Route::patch('/articles/{id}', [ArticleController::class, 'update']);
        Route::patch('/articles/{id}/state', [ArticleController::class, 'updateState']);
        Route::delete('/articles/{id}', [ArticleController::class, 'destroy']);
        Route::post('/articles/{id}/photos', [ArticleController::class, 'addPhotos'])
            ->middleware('throttle:30,1');
        Route::delete('/articles/{id}/photos/{photo}', [ArticleController::class, 'deletePhoto']);
        Route::patch('/articles/{id}/photos', [ArticleController::class, 'reorderPhotos']);
        Route::post('/articles/{id}/variants', [ArticleController::class, 'addVariant']);
        Route::patch('/variants/{id}', [ArticleController::class, 'updateVariant']);
        Route::delete('/variants/{id}', [ArticleController::class, 'deleteVariant']);
        Route::patch('/articles/{id}/stock', [ArticleController::class, 'updateStock']);
        Route::get('/articles/{id}/stock-movements', [ArticleController::class, 'stockMovements']);

        // --- Administration (validation boutiques, catégories, pages) ---
        Route::prefix('admin')->middleware('role:administrateur,gestionnaire')->group(function () {
            Route::get('/shops', [AdminShopController::class, 'index']);
            Route::patch('/shops/{id}/statut', [AdminShopController::class, 'updateStatut']);
            Route::post('/categories', [AdminCategorieController::class, 'store']);
            Route::patch('/categories/{id}', [AdminCategorieController::class, 'update']);
            Route::delete('/categories/{id}', [AdminCategorieController::class, 'destroy']);
            Route::get('/pages', [AdminPageController::class, 'index']);
            Route::post('/pages', [AdminPageController::class, 'store']);
            Route::patch('/pages/{id}', [AdminPageController::class, 'update']);
            Route::delete('/pages/{id}', [AdminPageController::class, 'destroy']);
        });
    });
});
