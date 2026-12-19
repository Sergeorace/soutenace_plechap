<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Configuration applicative publique (RF-MOB-04/13) : versions,
 * maintenance et feature flags lus depuis l'environnement.
 */
class AppConfigController extends Controller
{
    /** GET /app-config — public, lu au démarrage de l'app. */
    public function show(): JsonResponse
    {
        return response()->json([
            'min_version' => config('plechap.min_version', '1.0.0'),
            'latest_version' => config('plechap.latest_version', '1.0.0'),
            'force_update' => (bool) config('plechap.force_update', false),
            'maintenance' => (bool) config('plechap.maintenance', false),
            'maintenance_message' => config('plechap.maintenance_message'),
            'features' => [
                'data_saver' => (bool) config('plechap.feature_data_saver', true),
                'deep_links' => (bool) config('plechap.feature_deep_links', true),
            ],
        ]);
    }
}
