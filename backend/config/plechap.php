<?php

return [

    /*
    | Contrôle de version et maintenance de l'application mobile
    | (RF-MOB-04). min_version = sous laquelle l'app est bloquée
    | quand force_update est actif.
    */
    'min_version' => env('APP_MIN_VERSION', '1.0.0'),
    'latest_version' => env('APP_LATEST_VERSION', '1.0.0'),
    'force_update' => env('APP_FORCE_UPDATE', false),
    'maintenance' => env('APP_MAINTENANCE', false),
    'maintenance_message' => env('APP_MAINTENANCE_MESSAGE'),

    // Feature flags exposés à l'app (base Remote Config — RF-MOB-13).
    'feature_data_saver' => env('FEATURE_DATA_SAVER', true),
    'feature_deep_links' => env('FEATURE_DEEP_LINKS', true),

];
