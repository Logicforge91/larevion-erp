<?php

use App\CorsOriginPolicy;

$allowedOrigins = CorsOriginPolicy::resolve(
    env('CORS_ALLOWED_ORIGINS'),
    (string) env('APP_ENV', 'production'),
);

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS)
    |--------------------------------------------------------------------------
    |
    | EduNexa APIs are token-authenticated (no credentialed browser CORS).
    | Local and testing environments may use a wildcard for convenience, but
    | production requires an explicit comma-separated origin allowlist.
    |
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $allowedOrigins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 86400,

    'supports_credentials' => false,

];
