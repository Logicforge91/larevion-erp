<?php

use App\Http\Controllers\UnifiedDashboardController;
use App\Http\Controllers\WorkspaceScreenController;
use App\Support\WorkspaceRegistry;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| EduNexa single dashboard
|--------------------------------------------------------------------------
| One entry point for all 11 role workspaces. The legacy per-role homes
| (/workspace, /platform) were removed in Phase 4; see
| routes/web/auth/legacy.php for the flag-gated compatibility redirects.
| Post-login landings and the workspace switcher all resolve here.
*/

Route::middleware(['auth'])->group(function (): void {
    foreach (['teacher', 'student', 'parent'] as $role) {
        Route::prefix($role)->name($role.'.')->middleware(['tenant.resolve', 'tenant.member', 'role:'.$role, 'permission'])->group(function () use ($role): void {
            if ($role === 'student') {
                Route::get('lessons/{lesson}/media', [WorkspaceScreenController::class, 'downloadLessonMedia'])->whereNumber('lesson')->name('lesson-media');
            }
            if ($role === 'parent') {
                Route::post('applications', [WorkspaceScreenController::class, 'storeParentApplication'])->middleware('permission')->name('applications.store');
            }
            Route::get('{screen}', [WorkspaceScreenController::class, $role.'Screen'])
                ->whereIn('screen', WorkspaceScreenController::{$role.'Screens'}())->name('screen');
        });
    }
    Route::get('/dashboard', [UnifiedDashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/dashboard/{workspace}', [UnifiedDashboardController::class, 'index'])
        ->whereIn('workspace', WorkspaceRegistry::edunexaKeys())
        ->name('dashboard.workspace');
});
