<?php

use App\Http\Controllers\UnifiedDashboardController;
use App\Http\Controllers\WorkspaceScreenController;
use App\Support\WorkspaceRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| EduNexa single dashboard
|--------------------------------------------------------------------------
| One entry point for all 11 role workspaces. The canonical URL carries
| the workspace as a query parameter — /dashboard?workspace=platform —
| never as a path segment. The legacy /dashboard/{workspace} form below
| permanently redirects to the canonical query form (preserving any
| other query values); a bare /dashboard redirects to the signed-in
| user's own workspace (see UnifiedDashboardController). The legacy
| per-role homes (/workspace, /platform) were removed in Phase 4; see
| routes/web/auth/legacy.php for the flag-gated compatibility redirects.
| Post-login landings and the workspace switcher use this same form.
*/

Route::get('/dashboard/{workspace}', function (Request $request, string $workspace): RedirectResponse {
    $query = $request->query();
    unset($query['workspace']);

    return redirect()->to(WorkspaceRegistry::dashboardUrl($workspace, $query), 301);
})
    ->whereIn('workspace', WorkspaceRegistry::edunexaKeys())
    ->name('dashboard.workspace');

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
    Route::patch('/dashboard/configuration', [UnifiedDashboardController::class, 'updateConfiguration'])
        ->name('dashboard.configuration.update');
    Route::get('/dashboard', [UnifiedDashboardController::class, 'index'])
        ->name('dashboard');
});
