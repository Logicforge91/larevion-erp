<?php

return [

    /*
    |--------------------------------------------------------------------------
    | API Versioning
    |--------------------------------------------------------------------------
    |
    | The current supported major version. Routes live under /api/v1; a
    | future /api/v2 can be added alongside without breaking v1 clients.
    | Clients may pin a version with an Accept header such as
    | "application/vnd.edunexa.v1+json" and unsupported majors get a 406.
    |
    */

    'version' => (int) env('API_VERSION', 1),

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    |
    | Transactional lists default to 25 rows (hard cap 100). Lookup lists
    | (subjects, classes, categories) default to 100 with a higher cap so
    | dropdown-style consumers keep working while responses stay bounded.
    |
    */

    'pagination' => [
        'default_per_page' => (int) env('API_PER_PAGE', 25),
        'max_per_page' => (int) env('API_MAX_PER_PAGE', 100),
        'lookup_default_per_page' => (int) env('API_LOOKUP_PER_PAGE', 100),
        'lookup_max_per_page' => (int) env('API_LOOKUP_MAX_PER_PAGE', 500),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting (requests per minute)
    |--------------------------------------------------------------------------
    |
    | "api" applies to the whole api middleware group, keyed by user when
    | authenticated and by IP otherwise. "sensitive" is opt-in for heavy
    | endpoints (exports, imports, generation). "webhooks" bounds inbound
    | provider callbacks per IP + provider; signature verification still
    | runs for every accepted request.
    |
    */

    'rate_limits' => [
        'api' => (int) env('API_RATE_LIMIT', 600),
        'api_sensitive' => (int) env('API_SENSITIVE_RATE_LIMIT', 30),
        'webhooks' => (int) env('API_WEBHOOK_RATE_LIMIT', 120),
    ],

    /*
    |--------------------------------------------------------------------------
    | Outbound HTTP (third-party integrations)
    |--------------------------------------------------------------------------
    |
    | Global defaults for every Http:: client call made by the app: fail
    | fast instead of hanging a request/worker on a slow provider.
    |
    */

    'http' => [
        'timeout' => (int) env('API_HTTP_TIMEOUT', 10),
        'connect_timeout' => (int) env('API_HTTP_CONNECT_TIMEOUT', 3),
    ],

];
