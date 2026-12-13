<?php

use App\Http\Controllers\UnifiedDashboardController;
use App\Support\WorkspaceRegistry;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| EduNexa single dashboard
|--------------------------------------------------------------------------
| One entry point for all 11 role workspaces. The legacy per-role homes
| (/workspace, /teacher, /principal, ...) keep working as module screens;
| post-login landings and the workspace switcher all resolve here.
*/

Route::middleware(['auth'])->group(function (): void {
    Route::get('/dashboard', [UnifiedDashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/dashboard/{workspace}', [UnifiedDashboardController::class, 'index'])
        ->whereIn('workspace', WorkspaceRegistry::edunexaKeys())
        ->name('dashboard.workspace');

    // Legacy platform workspace URL (config/portals.php `platform.home_route`).
    Route::get('/platform', [UnifiedDashboardController::class, 'index'])
        ->name('platform.home');
});
