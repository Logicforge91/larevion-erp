<?php

use App\Http\Controllers\LegacyAuthController;
use App\Http\Controllers\VendorAuthController;
use Illuminate\Support\Facades\Route;

/*
 * Compatibility routes for legacy per-role authentication URLs.
 *
 * Each legacy URL redirects into the unified boundary (/login or
 * /register with `?module=...` preselected) and records telemetry
 * (auth.compatibility_redirect audit event + log line). Route names are
 * preserved so existing links keep resolving during migration. Remove a
 * route only after telemetry confirms it is unused.
 *
 * Exception: POST /vendor/register stays functional (it is the only
 * public self-registration payload; a redirect would drop it) and now
 * registers through the same RegistrationService/SessionTokenService.
 */

$legacyModules = [
    // url prefix => [workspace module key, has register route]
    'super-admin' => ['platform', true],
    'school-admin' => ['school_admin', true],
    'school-owner' => ['school_owner', false],
    'principal' => ['principal', true],
    'teacher' => ['teacher', true],
    'student' => ['student', true],
    'parent' => ['parent', true],
    'accountant' => ['accountant', true],
    'hr' => ['hr', true],
    'librarian' => ['librarian', false],
    'transport-manager' => ['transport_manager', false],
    'vendor' => ['vendor', true],
];

foreach ($legacyModules as $prefix => [$module, $hasRegister]) {
    Route::get("/{$prefix}/login", [LegacyAuthController::class, 'login'])
        ->defaults('module', $module)
        ->name("{$prefix}.login");
    Route::post("/{$prefix}/login", [LegacyAuthController::class, 'login'])
        ->defaults('module', $module)
        ->middleware('throttle:login')
        ->name("{$prefix}.login.store");

    if ($hasRegister) {
        Route::get("/{$prefix}/register", [LegacyAuthController::class, 'register'])
            ->defaults('module', $module)
            ->name("{$prefix}.register");
        if ($prefix !== 'vendor') {
            Route::post("/{$prefix}/register", [LegacyAuthController::class, 'register'])
                ->defaults('module', $module)
                ->middleware('throttle:5,1')
                ->name("{$prefix}.register.store");
        }
    }
}

// Vendor registration: GET redirects to the canonical form; POST remains
// functional as the compatibility registration endpoint.
Route::post('/vendor/register', [VendorAuthController::class, 'register'])
    ->middleware('throttle:10,1')
    ->name('vendor.register.store');
