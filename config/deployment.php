<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Required deployment environment
    |--------------------------------------------------------------------------
    |
    | Keep these values in the cached configuration so deployment validation
    | still works after Laravel stops loading the .env file at runtime.
    |
    */

    'required_env' => [
        'APP_KEY' => env('APP_KEY'),
        'APP_URL' => env('APP_URL'),
        'DB_CONNECTION' => env('DB_CONNECTION'),
        'DB_HOST' => env('DB_HOST'),
        'DB_PORT' => env('DB_PORT'),
        'DB_DATABASE' => env('DB_DATABASE'),
        'DB_USERNAME' => env('DB_USERNAME'),
        'QUEUE_CONNECTION' => env('QUEUE_CONNECTION'),
        'CACHE_STORE' => env('CACHE_STORE'),
        'SESSION_DRIVER' => env('SESSION_DRIVER'),
        'FILESYSTEM_DISK' => env('FILESYSTEM_DISK'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue worker heartbeat
    |--------------------------------------------------------------------------
    |
    | Queue workers update this shared cache key while their daemon loop is
    | alive. The deployment validator uses it to catch a missing worker after
    | a release or process restart.
    |
    */

    'queue_heartbeat_key' => env('DEPLOYMENT_QUEUE_HEARTBEAT_KEY', 'deployment:queue-worker:heartbeat'),
    'queue_heartbeat_interval_seconds' => (int) env('DEPLOYMENT_QUEUE_HEARTBEAT_INTERVAL', 30),
    'queue_heartbeat_ttl_seconds' => (int) env('DEPLOYMENT_QUEUE_HEARTBEAT_TTL', 120),

];
