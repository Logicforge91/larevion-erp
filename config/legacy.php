<?php

use App\Http\Controllers\LegacyAuthController;
use App\Http\Controllers\UiKitController;
use App\Http\Controllers\VendorAuthController;
use App\Services\AuthService;
use App\Services\LoginAction;
use App\Services\MfaService;
use App\Services\OtpService;
use App\Services\SessionService;
use App\Services\TenantResolver;

/*
|--------------------------------------------------------------------------
| Phase 4 legacy-removal compatibility flag
|--------------------------------------------------------------------------
| Canonical surfaces: /login, /register, /dashboard (see routes/web/auth.php
| and routes/web/dashboard.php). The per-role auth URLs and the /workspace +
| /platform dashboard aliases below are deprecated.
|
| Deployment sequence:
|  1. Ship with LEGACY_COMPATIBILITY_REDIRECTS=true on staging/production:
|     legacy URLs redirect to the canonical boundary and every hit is
|     recorded by TrackLegacyRouteUsage (log line `legacy-route.hit` plus an
|     `auth.compatibility_redirect` audit row). Run one release cycle and
|     review with `php artisan legacy:telemetry-report`.
|  2. When the report is clean, ship with the flag disabled (the default):
|     no legacy route is registered and hits 404 (still logged when the web
|     middleware runs).
|  3. After that deprecation window, delete routes/web/auth/legacy.php and
|     this config file entirely (Phase 4 step 10).
|
| Toggling the flag requires a deploy / `php artisan config:clear` because
| routes are registered conditionally at boot.
*/

return [
    'compatibility_redirects' => env('LEGACY_COMPATIBILITY_REDIRECTS', false),

    // URI prefixes (first path segment) and exact URIs instrumented as
    // legacy usage. Per-role segments double as live workspace prefixes
    // (teacher/{screen}, student/{screen}, parent/{screen}), so only the
    // exact /login and /register suffixes underneath them are legacy.
    'auth_prefixes' => [
        'super-admin', 'school-admin', 'school-owner', 'principal', 'teacher',
        'student', 'parent', 'accountant', 'hr', 'librarian',
        'transport-manager', 'vendor',
    ],

    'auth_suffixes' => ['login', 'register'],

    'exact_uris' => [
        'workspace',
        'platform',
        'platform/schools',
        'register-school',
        'ui-kit',
    ],

    'deprecated_path_prefixes' => ['workspace/modules'],

    // Route names that must no longer be registered once the flag is off.
    // Kept here so the telemetry report and LegacyRemovalTest share one list.
    'deprecated_route_names' => [
        'school-admin.dashboard',
        'platform.home',
        'ui-kit',
    ],

    'deprecated_classes' => [
        LegacyAuthController::class,
        VendorAuthController::class,
        UiKitController::class,
        AuthService::class,
        LoginAction::class,
        MfaService::class,
        OtpService::class,
        SessionService::class,
        TenantResolver::class,
    ],
];
