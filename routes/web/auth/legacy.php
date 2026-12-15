<?php

use App\Support\WorkspaceRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * Phase 4 compatibility layer — DELETE this file (and config/legacy.php)
 * after one clean telemetry release cycle. See config/legacy.php.
 *
 * Nothing here is registered unless LEGACY_COMPATIBILITY_REDIRECTS=true.
 * The deprecated controllers (LegacyAuthController, VendorAuthController)
 * were removed in Phase 4; in compatibility mode these closures preserve
 * the historical redirect behaviour without them, and
 * TrackLegacyRouteUsage records every hit. With the flag off (the
 * shipped default) legacy URLs 404.
 *
 * Note: POST /vendor/register historically stayed functional. In
 * compatibility mode it now redirects to the canonical vendor form
 * (payload must be re-submitted at /register?module=vendor), matching the
 * GET endpoints; canonical vendor registration is POST /register.
 */

if (! config('legacy.compatibility_redirects', false)) {
    return;
}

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

$redirectTo = function (Request $request, string $module, string $kind): RedirectResponse {
    $query = ['module' => $module];
    foreach (['intended', 'school_slug'] as $key) {
        $value = $request->query($key);
        if (is_string($value) && $value !== '') {
            $query[$key] = $value;
        }
    }

    return redirect()->to(route($kind, $query, false));
};

foreach ($legacyModules as $prefix => [$module, $hasRegister]) {
    Route::match(['GET', 'HEAD', 'POST'], "/{$prefix}/login", fn (Request $request) => $redirectTo($request, $module, 'login'))
        ->name("{$prefix}.login");
    Route::post("/{$prefix}/login", fn (Request $request) => $redirectTo($request, $module, 'login'))
        ->middleware('throttle:login')
        ->name("{$prefix}.login.store");

    if ($hasRegister) {
        Route::get("/{$prefix}/register", fn (Request $request) => $redirectTo($request, $module, 'register'))
            ->name("{$prefix}.register");
        if ($prefix !== 'vendor') {
            Route::post("/{$prefix}/register", fn (Request $request) => $redirectTo($request, $module, 'register'))
                ->middleware('throttle:5,1')
                ->name("{$prefix}.register.store");
        }
    }
}

Route::post('/vendor/register', fn (Request $request) => $redirectTo($request, 'vendor', 'register'))
    ->middleware('throttle:10,1')
    ->name('vendor.register.store');

// Dashboard aliases (canonical: /dashboard?workspace=<key>).
Route::middleware(['auth'])->group(function (): void {
    Route::get('/workspace', fn (Request $request): RedirectResponse => redirect()->to(WorkspaceRegistry::dashboardUrlForUser($request->user())))
        ->name('school-admin.dashboard');
    Route::get('/platform', fn (): RedirectResponse => redirect()->to(route('dashboard', ['workspace' => 'platform'], false)))
        ->name('platform.home');
});
