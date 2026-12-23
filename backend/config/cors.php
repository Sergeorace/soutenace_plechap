<?php

/*
|--------------------------------------------------------------------------
| CORS — domaines autorisés (whitelist stricte, pas de '*' sur l'API).
| Liste configurable via CORS_ALLOWED_ORIGINS (séparés par des virgules).
|--------------------------------------------------------------------------
*/

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_origins' => array_filter(array_map(
        'trim',
        explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:7357,http://localhost:7358,http://127.0.0.1:7357,http://127.0.0.1:7358')),
    )),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Content-Type', 'Authorization', 'Accept', 'X-Requested-With', 'X-Signature', 'Idempotency-Key'],
    'exposed_headers' => [],
    'max_age' => 600,
    'supports_credentials' => false,
];
