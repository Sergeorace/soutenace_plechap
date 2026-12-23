<?php

use App\Http\Controllers\Api\V1\Admin\CategorieController as AdminCategorieController;
use App\Http\Controllers\Api\V1\Admin\PageController as AdminPageController;
use App\Http\Controllers\Api\V1\Admin\ReferentielController as AdminReferentielController;
use App\Http\Controllers\Api\V1\Admin\ShopController as AdminShopController;
use App\Http\Controllers\Api\V1\AdminOpsController;
use App\Http\Controllers\Api\V1\AdresseController;
use App\Http\Controllers\Api\V1\AppConfigController;
use App\Http\Controllers\Api\V1\ArticleController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AvisController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CourierController;
use App\Http\Controllers\Api\V1\DeliveryController;
use App\Http\Controllers\Api\V1\ExtrasController;
use App\Http\Controllers\Api\V1\FavoriController;
use App\Http\Controllers\Api\V1\GeoController;
use App\Http\Controllers\Api\V1\HelpController;
use App\Http\Controllers\Api\V1\LitigeController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MerchantOrderController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\ShopController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\TrackingController;
use App\Http\Controllers\Api\V1\UploadController;
use App\Http\Controllers\Api\V1\VitrineController;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Pléchap v1
|--------------------------------------------------------------------------
| JWT Bearer (Sanctum, 15 min) + refresh token rotatif.
| En-tête Idempotency-Key exigé sur les créations sensibles.
*/

// Auth des canaux privés Reverb (Echo/Pusher) via jeton Sanctum.
Broadcast::routes(['prefix' => 'v1', 'middleware' => ['auth:sanctum']]);

Route::prefix('v1')->group(function () {

    // --- Authentification OTP (RF-CPT-01, RF-CPT-09) ---
    Route::prefix('auth')->group(function () {
        Route::post('/signup', [AuthController::class, 'signup'])
            ->middleware('throttle:10,1');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:10,1');
        Route::post('/password/forgot', [AuthController::class, 'forgotPassword'])
            ->middleware('throttle:5,1');
        Route::post('/password/reset', [AuthController::class, 'resetPassword'])
            ->middleware('throttle:5,1');
        Route::post('/otp/request', [AuthController::class, 'requestOtp'])
            ->middleware('throttle:10,1');
        Route::post('/otp/verify', [AuthController::class, 'verifyOtp'])
            ->middleware('throttle:20,1');
        Route::post('/refresh', [AuthController::class, 'refresh'])
            ->middleware('throttle:30,1');
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:10,1');
    });

    // --- Vitrine publique (RF-VIT-01 à 05, 09) ---
    Route::prefix('vitrine')->group(function () {
        Route::get('/home', [VitrineController::class, 'home']);
        Route::get('/articles', [VitrineController::class, 'articles']);
        Route::get('/articles/{id}', [VitrineController::class, 'article']);
        Route::get('/boutiques', [VitrineController::class, 'boutiques']);
        Route::get('/boutiques/{slug}', [VitrineController::class, 'boutique']);
        Route::get('/categories', [VitrineController::class, 'categories']);
        Route::get('/couriers', [VitrineController::class, 'couriers']);
        Route::get('/pages/{slug}', [VitrineController::class, 'page']);
    });

    // --- Aide & FAQ publiques (RF-SUP-01/03) ---
    Route::get('/help/faqs', [HelpController::class, 'faqs']);
    Route::get('/help/tutorials', [HelpController::class, 'tutorials']);

    // --- Panier & tunnel de commande : invité (X-Guest-Token) ou compte ---
    // (RF-CMD-01 à 05, 09 ; auth Sanctum optionnelle via en-tête Bearer)
    Route::prefix('cart')->group(function () {
        Route::get('/', [CartController::class, 'show']);
        Route::post('/items', [CartController::class, 'addItem']);
        Route::patch('/items/{id}', [CartController::class, 'updateItem']);
        Route::delete('/items/{id}', [CartController::class, 'removeItem']);
        Route::delete('/', [CartController::class, 'clear']);
        Route::post('/promo', [ExtrasController::class, 'cartPromo']);
        Route::post('/quote', [CartController::class, 'quote']);
    });
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{id}/whatsapp', [MerchantOrderController::class, 'whatsapp']);
    Route::post('/shipping/quote', [CartController::class, 'quote']);
    Route::get('/zones', [AdresseController::class, 'zones']);

    // Référentiel géographique national (régions → localités).
    Route::prefix('geo')->group(function () {
        Route::get('/regions', [GeoController::class, 'regions']);
        Route::get('/tree', [GeoController::class, 'tree']);
        Route::get('/search', [GeoController::class, 'search']);
        Route::get('/coverage', [GeoController::class, 'coverage']);
        Route::get('/{id}/children', [GeoController::class, 'children']);
        Route::get('/{id}', [GeoController::class, 'show']);
    });

    // --- Configuration applicative publique : version, maintenance, flags (RF-MOB-04/13) ---
    Route::get('/app-config', [AppConfigController::class, 'show']);

    // --- Suivi public d'une livraison par numéro (RF-SUI-01/02/05) ---
    Route::get('/tracking/{numero}', [TrackingController::class, 'show']);

    // --- Paiements : webhook opérateur public + catalogue abonnements + avis boutique ---
    Route::post('/webhooks/payment/{provider}', [PaymentController::class, 'webhook'])
        ->middleware('throttle:60,1');
    Route::get('/subscription/plans', [SubscriptionController::class, 'plans']);
    Route::get('/boutiques/{id}/avis', [AvisController::class, 'forBoutique']);
    Route::get('/articles/{id}/avis', [AvisController::class, 'forArticle']);

    Route::middleware('auth:sanctum')->group(function () {
        // --- Compte (RF-CPT-02, RF-CPT-07) ---
        Route::get('/me', [AuthController::class, 'me']);
        Route::patch('/me', [MeController::class, 'update']);
        Route::get('/me/roles', [MeController::class, 'roles']);
        Route::post('/me/active-role', [MeController::class, 'activeRole']);
        Route::get('/me/consents', [MeController::class, 'consents']);
        Route::post('/me/consents', [MeController::class, 'storeConsent']);
        Route::get('/me/devices', [MeController::class, 'devices']);
        Route::delete('/me/devices/{id}', [MeController::class, 'destroyDevice']);
        Route::delete('/me', [MeController::class, 'destroyMe']);
        Route::patch('/me/notification-prefs', [MeController::class, 'notificationPrefs']);
        Route::post('/me/phone/change', [MeController::class, 'changePhone']);
        Route::put('/me/pin', [MeController::class, 'setPin']);
        Route::delete('/me/pin', [MeController::class, 'deletePin']);
        Route::post('/me/pin/verify', [MeController::class, 'verifyPin']);
        Route::get('/me/blacklist', [MeController::class, 'blacklistStatus']);
        Route::post('/me/blacklist/appeal', [MeController::class, 'blacklistAppeal']);

        // --- Uploads (RF-ART-05) ---
        Route::post('/uploads', [UploadController::class, 'store']);

        // --- Boutiques commerçant (RF-BOU-01/02/07, RF-CPT-05) ---
        Route::get('/shops', [ShopController::class, 'index']);
        Route::post('/shops', [ShopController::class, 'store']);
        Route::get('/shops/{id}', [ShopController::class, 'show']);
        Route::patch('/shops/{id}', [ShopController::class, 'update']);
        Route::patch('/shops/{id}/settings', [ShopController::class, 'updateSettings']);
        Route::get('/shops/{shop}/employees', [ShopController::class, 'employees']);
        Route::post('/shops/{shop}/employees', [ShopController::class, 'storeEmployee']);
        Route::patch('/shops/{shop}/employees/{employee}', [ShopController::class, 'updateEmployee']);
        Route::delete('/shops/{shop}/employees/{employee}', [ShopController::class, 'destroyEmployee']);
        Route::get('/shops/{shop}/couriers', [ShopController::class, 'couriers']);
        Route::post('/shops/{shop}/couriers', [ShopController::class, 'storeCourier']);
        Route::delete('/shops/{shop}/couriers/{livreur}', [ShopController::class, 'destroyCourier']);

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
        Route::post('/articles/{id}/promotions', [ExtrasController::class, 'storePromotion']);
        Route::post('/shops/{shop}/articles/import', [ExtrasController::class, 'importArticles']);
        Route::get('/articles/{id}/stock-movements', [ArticleController::class, 'stockMovements']);

        // --- Commandes client (RF-CMD-05/07/10) ---
        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{id}', [OrderController::class, 'show']);
        Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel']);
        Route::post('/orders/{id}/return-request', [OrderController::class, 'returnRequest']);
        Route::post('/orders/{id}/acompte', [ExtrasController::class, 'acompte']);
        Route::get('/favorites', [FavoriController::class, 'index']);
        Route::post('/favorites', [FavoriController::class, 'store']);
        Route::delete('/favorites/{article}', [FavoriController::class, 'destroy']);
        Route::get('/wallet/credits', [ExtrasController::class, 'credits']);
        Route::post('/avis/{id}/reply', [ExtrasController::class, 'avisReply']);
        Route::get('/deliveries/{id}/label', [ExtrasController::class, 'label']);
        Route::get('/deliveries/{id}/courier', [ExtrasController::class, 'courierIdentity']);
        Route::get('/deliveries/{id}/messages', [ExtrasController::class, 'messages']);
        Route::post('/deliveries/{id}/messages', [ExtrasController::class, 'storeMessage']);
        Route::post('/couriers/me/sos', [ExtrasController::class, 'sos']);
        Route::post('/couriers/me/documents', [ExtrasController::class, 'courierDocument']);
        Route::get('/couriers/me/documents', [ExtrasController::class, 'courierDocuments']);
        Route::post('/couriers/me/selfie', [ExtrasController::class, 'courierSelfie']);
        Route::post('/addresses/from-share', [ExtrasController::class, 'addressFromShare']);
        Route::post('/addresses/{id}/attachments', [ExtrasController::class, 'addressAttachment']);
        Route::get('/subscription/simulate', [ExtrasController::class, 'simulate']);
        Route::patch('/subscription/payment-source', [ExtrasController::class, 'paymentSource']);
        Route::get('/orders/{id}/receipt.pdf', [OrderController::class, 'receipt']);

        // --- Carnet d'adresses (RF-ADR-01/04/08) ---
        Route::get('/addresses', [AdresseController::class, 'index']);
        Route::get('/addresses/suggestions', [AdresseController::class, 'suggestions']);
        Route::post('/addresses', [AdresseController::class, 'store']);
        Route::patch('/addresses/{id}', [AdresseController::class, 'update']);
        Route::delete('/addresses/{id}', [AdresseController::class, 'destroy']);

        // --- Commandes commerçant (RF-CMD-06/08/09/11) ---
        Route::get('/shops/{shop}/orders', [MerchantOrderController::class, 'index']);
        Route::post('/shops/{shop}/orders', [MerchantOrderController::class, 'storeManual']);
        Route::get('/shops/{shop}/orders/{id}', [MerchantOrderController::class, 'show']);
        Route::post('/shops/{shop}/orders/{id}/status', [MerchantOrderController::class, 'updateStatus']);
        Route::post('/shops/{shop}/orders/{id}/confirm', [MerchantOrderController::class, 'confirm']);
        Route::post('/shops/{shop}/orders/{id}/reject', [MerchantOrderController::class, 'reject']);

        // --- Paiements, portefeuilles, abonnements (RF-PAI, RF-ABO) ---
        Route::post('/payments', [PaymentController::class, 'store']);
        Route::get('/payments/{id}', [PaymentController::class, 'show']);
        Route::post('/payments/{id}/simulate', [PaymentController::class, 'simulate']);
        Route::post('/payments/{id}/refund', [PaymentController::class, 'refund'])
            ->middleware('role:administrateur,gestionnaire');
        Route::get('/wallets', [PaymentController::class, 'wallets']);
        Route::get('/wallets/statement.csv', [PaymentController::class, 'statementCsv']);
        Route::post('/shops/{shop}/payouts', [PaymentController::class, 'payout']);
        Route::get('/subscription/me', [SubscriptionController::class, 'me']);
        Route::get('/subscription/invoices', [SubscriptionController::class, 'invoices']);
        Route::get('/subscription/invoices/{id}.pdf', [SubscriptionController::class, 'invoicePdf']);
        Route::post('/subscription/subscribe', [SubscriptionController::class, 'subscribe']);
        Route::post('/subscription/change', [SubscriptionController::class, 'change']);
        Route::post('/subscription/cancel', [SubscriptionController::class, 'cancel']);

        // --- Litiges & avis (INC, EVA) ---
        Route::post('/litiges', [LitigeController::class, 'store']);
        Route::get('/litiges/mine', [LitigeController::class, 'mine']);
        Route::get('/litiges/{id}', [LitigeController::class, 'show']);
        Route::post('/litiges/{id}/preuves', [LitigeController::class, 'addPreuve']);
        Route::post('/avis', [AvisController::class, 'store']);

        // --- Support & signalements (RF-SUP-02/04/05, RF-ART-07) ---
        Route::post('/tickets', [TicketController::class, 'store']);
        Route::get('/tickets', [TicketController::class, 'mine']);
        Route::get('/tickets/{id}', [TicketController::class, 'show']);
        Route::post('/tickets/{id}/messages', [TicketController::class, 'addMessage']);
        Route::post('/reports', [ReportController::class, 'store']);

        // --- Centre de notifications (RF-COM-09) ---
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);

        // --- Livraisons (RF-LIV-01/04/05, RF-SUI-01/04/06) ---
        Route::get('/deliveries/mine', [DeliveryController::class, 'mine']);
        Route::get('/livreurs', [DeliveryController::class, 'couriers']);
        Route::get('/shops/{shop}/deliveries', [DeliveryController::class, 'indexForShop']);
        Route::get('/shops/{shop}/deliveries/map', [DeliveryController::class, 'mapForShop']);
        Route::get('/deliveries/{id}', [DeliveryController::class, 'show']);
        Route::post('/deliveries/{id}/cancel', [DeliveryController::class, 'cancel']);
        Route::post('/deliveries/{id}/reschedule', [DeliveryController::class, 'reschedule']);
        Route::post('/deliveries/{id}/return', [DeliveryController::class, 'returnToShop']);
        Route::post('/deliveries/{id}/assign', [DeliveryController::class, 'assign']);
        Route::post('/deliveries/{id}/offers', [DeliveryController::class, 'sendOffers']);
        Route::post('/deliveries/{id}/status', [DeliveryController::class, 'transition']);

        // --- Application livreur (RF-LVR-01 à 09) ---
        Route::prefix('courier')->group(function () {
            Route::get('/profile', [CourierController::class, 'profile']);
            Route::post('/register', [CourierController::class, 'register']);
            Route::post('/availability', [CourierController::class, 'availability']);
            Route::get('/missions', [CourierController::class, 'missions']);
            Route::get('/missions/{id}', [CourierController::class, 'mission']);
            Route::post('/missions/{id}/status', [CourierController::class, 'transition']);
            Route::post('/missions/{id}/deliver', [CourierController::class, 'deliver']);
            Route::post('/missions/{id}/incident', [CourierController::class, 'incident']);
            Route::post('/offers/{offre}/accept', [CourierController::class, 'acceptOffer']);
            Route::post('/offers/{offre}/decline', [CourierController::class, 'declineOffer']);
            Route::post('/positions', [CourierController::class, 'positions'])
                ->middleware('throttle:120,1');
            Route::get('/cash', [CourierController::class, 'cash']);
            Route::get('/stats', [CourierController::class, 'stats']);
            Route::post('/cash/reverse', [CourierController::class, 'cashReverse']);
        });

        // --- Administration (validation boutiques, catégories, pages) ---
        Route::prefix('admin')->middleware('role:administrateur,gestionnaire')->group(function () {
            Route::get('/shops', [AdminShopController::class, 'index']);
            Route::patch('/shops/{id}/statut', [AdminShopController::class, 'updateStatut']);
            Route::get('/categories', [AdminReferentielController::class, 'categoriesIndex']);
            Route::post('/categories', [AdminCategorieController::class, 'store']);
            Route::patch('/categories/{id}', [AdminCategorieController::class, 'update']);
            Route::delete('/categories/{id}', [AdminCategorieController::class, 'destroy']);
            Route::get('/pages', [AdminPageController::class, 'index']);
            Route::post('/pages', [AdminPageController::class, 'store']);
            Route::patch('/pages/{id}', [AdminPageController::class, 'update']);
            Route::delete('/pages/{id}', [AdminPageController::class, 'destroy']);

            // --- Litiges, abonnements, rapports (INC, ABO, RAP) ---
            Route::get('/litiges', [LitigeController::class, 'adminIndex']);
            Route::post('/litiges/{id}/resolve', [LitigeController::class, 'resolve']);
            Route::get('/subscriptions/stats', [SubscriptionController::class, 'stats']);
            Route::get('/reports/payments', [ReportController::class, 'paymentsStats']);
            Route::get('/reports/finance.csv', [ReportController::class, 'finance']);
            Route::get('/reports/finance.pdf', [ReportController::class, 'financePdf']);
            Route::get('/audit', [AdminOpsController::class, 'audit']);
            Route::get('/users', [AdminOpsController::class, 'users']);
            Route::get('/blacklist', [AdminOpsController::class, 'blacklistIndex']);
            Route::post('/blacklist', [AdminOpsController::class, 'blacklistStore']);
            Route::delete('/blacklist/{id}', [AdminOpsController::class, 'blacklistDestroy']);
            Route::get('/avis', [AvisController::class, 'adminIndex']);
            Route::patch('/avis/{id}', [AvisController::class, 'adminUpdate']);

            // --- Support, signalements, modèles, dashboard (SUP, ADM, RAP) ---
            Route::get('/dashboard', [AdminOpsController::class, 'dashboard']);
            Route::get('/tickets', [TicketController::class, 'adminIndex']);
            Route::post('/tickets/{id}/reply', [TicketController::class, 'adminReply']);
            Route::get('/reports', [ReportController::class, 'reportsIndex']);
            Route::patch('/reports/{id}', [ReportController::class, 'reportsUpdate']);
            Route::get('/message-templates', [AdminOpsController::class, 'templatesIndex']);
            Route::post('/message-templates', [AdminOpsController::class, 'templateStore']);
            Route::patch('/message-templates/{id}', [AdminOpsController::class, 'templateUpdate']);
            Route::delete('/message-templates/{id}', [AdminOpsController::class, 'templateDestroy']);

            // --- Référentiels : zones, tarifs, offres, bannières, relais, config, livreurs ---
            Route::get('/zones', [AdminReferentielController::class, 'zonesIndex']);
            Route::post('/zones', [AdminReferentielController::class, 'zoneStore']);
            Route::patch('/zones/{id}', [AdminReferentielController::class, 'zoneUpdate']);
            Route::delete('/zones/{id}', [AdminReferentielController::class, 'zoneDestroy']);
            Route::get('/tariffs', [AdminReferentielController::class, 'tarifsIndex']);
            Route::post('/tariffs', [AdminReferentielController::class, 'tarifStore']);
            Route::patch('/tariffs/{id}', [AdminReferentielController::class, 'tarifUpdate']);
            Route::delete('/tariffs/{id}', [AdminReferentielController::class, 'tarifDestroy']);
            Route::get('/plans', [AdminReferentielController::class, 'offresIndex']);
            Route::post('/plans', [AdminReferentielController::class, 'offreStore']);
            Route::patch('/plans/{id}', [AdminReferentielController::class, 'offreUpdate']);
            Route::get('/banners', [AdminReferentielController::class, 'banniereIndex']);
            Route::post('/banners', [AdminReferentielController::class, 'banniereStore']);
            Route::patch('/banners/{id}', [AdminReferentielController::class, 'banniereUpdate']);
            Route::delete('/banners/{id}', [AdminReferentielController::class, 'banniereDestroy']);
            Route::get('/relay-points', [AdminReferentielController::class, 'pointsIndex']);
            Route::post('/relay-points', [AdminReferentielController::class, 'pointStore']);
            Route::patch('/relay-points/{id}', [AdminReferentielController::class, 'pointUpdate']);
            Route::delete('/relay-points/{id}', [AdminReferentielController::class, 'pointDestroy']);
            Route::get('/config', [AdminReferentielController::class, 'configIndex']);
            Route::patch('/config', [AdminReferentielController::class, 'configUpdate']);
            Route::get('/couriers', [AdminReferentielController::class, 'couriersIndex']);
            Route::patch('/couriers/{id}', [AdminReferentielController::class, 'courierUpdate']);
            Route::get('/promo-codes', [ExtrasController::class, 'promoCodesIndex']);
            Route::post('/promo-codes', [ExtrasController::class, 'promoCodeStore']);
            Route::patch('/promo-codes/{id}', [ExtrasController::class, 'promoCodeUpdate']);
        });

        // --- Rapport des ventes d'une boutique (propriétaire/admin) ---
        Route::get('/shops/{shop}/reports/sales.csv', [ReportController::class, 'sales']);
        Route::get('/shops/{id}/dashboard', [ShopController::class, 'dashboard']);
        Route::get('/shops/{id}/stats', [ShopController::class, 'stats']);
        Route::get('/shops/{id}/share', [ShopController::class, 'share']);
    });
});
