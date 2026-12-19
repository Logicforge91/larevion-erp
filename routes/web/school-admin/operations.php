<?php

use App\Http\Controllers\OperationsController;
use App\Http\Controllers\SuperAdminController;
use App\Support\WorkspaceRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/roles-permissions', [SuperAdminController::class, 'show'])
    ->middleware(['auth', 'platform.permission'])
    ->defaults('module', 'roles-permissions')
    ->name('super-admin.roles-permissions');

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,librarian,transport_manager,super_admin,principal,accountant,hr', 'subscription.module'])->group(function (): void {
    Route::get('/settings/users', [OperationsController::class, 'show'])
        ->middleware(['auth', 'permission', 'module.permission:settings'])
        ->defaults('module', 'settings')
        ->defaults('screen', 'users')
        ->name('school-admin.users.index');
    Route::get('/settings/users/records/{user}', [OperationsController::class, 'showUser'])
        ->whereNumber('user')
        ->middleware('module.permission:settings')
        ->name('school-admin.users.show');
    Route::post('/settings/users', [OperationsController::class, 'storeUser'])
        ->middleware(['auth', 'permission', 'module.permission:settings'])
        ->name('school-admin.users.store');
    Route::post('/settings/branches', [OperationsController::class, 'storeBranch'])
        ->middleware(['auth', 'permission', 'module.permission:settings'])
        ->name('school-admin.branches.store');
    Route::patch('/settings/branches/{branch}', [OperationsController::class, 'updateBranch'])
        ->whereNumber('branch')
        ->middleware(['auth', 'permission', 'module.permission:settings'])
        ->name('school-admin.branches.update');
    Route::delete('/settings/branches/{branch}', [OperationsController::class, 'destroyBranch'])
        ->whereNumber('branch')
        ->middleware(['auth', 'permission', 'module.permission:settings'])
        ->name('school-admin.branches.destroy');
    Route::get('/settings/branches/records/{branch}', [OperationsController::class, 'showBranch'])
        ->whereNumber('branch')
        ->middleware('module.permission:settings')
        ->name('school-admin.branches.show');
    Route::post('/hr/departments', [OperationsController::class, 'storeDepartment'])
        ->middleware(['auth', 'permission', 'module.permission:hr'])
        ->name('school-admin.departments.store');
    Route::patch('/hr/departments/{department}', [OperationsController::class, 'updateDepartment'])
        ->whereNumber('department')
        ->middleware(['auth', 'permission', 'module.permission:hr'])
        ->name('school-admin.departments.update');
    Route::delete('/hr/departments/{department}', [OperationsController::class, 'destroyDepartment'])
        ->whereNumber('department')
        ->middleware(['auth', 'permission', 'module.permission:hr'])
        ->name('school-admin.departments.destroy');
    Route::patch('/settings/profile', [OperationsController::class, 'updateSchoolProfile'])
        ->middleware(['auth', 'permission', 'module.permission:settings'])
        ->name('school-admin.school-profile.update');
    Route::post('/settings/branding', [OperationsController::class, 'updateBranding'])
        ->middleware(['auth', 'permission', 'module.permission:settings'])
        ->name('school-admin.branding.update');
    Route::patch('/settings/{screen}', [OperationsController::class, 'updateSchoolSettings'])
        ->whereIn('screen', ['general', 'academic', 'notifications', 'security'])
        ->middleware(['auth', 'permission', 'module.permission:settings'])
        ->name('school-admin.settings.update');
    Route::patch('/settings/users/{user}', [OperationsController::class, 'updateUserStatus'])
        ->whereNumber('user')
        ->middleware(['auth', 'permission', 'module.permission:settings'])
        ->name('school-admin.users.status');
    Route::post('/settings/roles', [OperationsController::class, 'createRole'])
        ->middleware(['auth', 'permission', 'module.permission:settings'])
        ->name('school-admin.roles.store');
    Route::put('/settings/roles/{role}/permissions', [OperationsController::class, 'updateRolePermissions'])
        ->whereNumber('role')
        ->middleware(['auth', 'permission', 'module.permission:settings'])
        ->name('school-admin.roles.permissions');
    Route::put('/settings/users/{user}/roles', [OperationsController::class, 'assignUserRoles'])
        ->whereNumber('user')
        ->middleware(['auth', 'permission', 'module.permission:settings'])
        ->name('school-admin.users.roles');
    Route::post('/{module}/{screen}/records/import', [OperationsController::class, 'importRecords'])
        ->whereIn('module', OperationsController::modules())
        ->where('screen', '[a-z0-9-]+')
        ->middleware('module.permission')
        ->name('school-admin.workspace.records.import');
    Route::post('/{module}/{screen}/records/bulk', [OperationsController::class, 'bulkRecords'])
        ->whereIn('module', OperationsController::modules())
        ->where('screen', '[a-z0-9-]+')
        ->middleware('module.permission')
        ->name('school-admin.workspace.records.bulk');
    Route::post('/{module}/{screen}/records', [OperationsController::class, 'storeRecord'])
        ->whereIn('module', OperationsController::modules())
        ->where('screen', '[a-z0-9-]+')
        ->middleware('module.permission')
        ->name('school-admin.workspace.records.store');
    Route::patch('/{module}/{screen}/records/{record}', [OperationsController::class, 'updateRecord'])
        ->whereIn('module', OperationsController::modules())
        ->where('screen', '[a-z0-9-]+')
        ->whereNumber('record')
        ->middleware('module.permission')
        ->name('school-admin.workspace.records.update');
    Route::delete('/{module}/{screen}/records/{record}', [OperationsController::class, 'destroyRecord'])
        ->whereIn('module', OperationsController::modules())
        ->where('screen', '[a-z0-9-]+')
        ->whereNumber('record')
        ->middleware('module.permission')
        ->name('school-admin.workspace.records.destroy');
    Route::get('/{module}', [OperationsController::class, 'index'])
        ->whereIn('module', [...OperationsController::modules(), ...SuperAdminController::modules()])
        ->middleware('module.permission')
        ->name('super-admin.module');
    Route::get('/{module}/{screen}', [OperationsController::class, 'show'])
        ->whereIn('module', OperationsController::modules())
        ->where('screen', '[a-z0-9-]+')
        ->middleware('module.permission')
        ->name('school-admin.operations.screen');
});

// Legacy bookmark compatibility: /workspace/modules/{path} -> /{path}?workspace=…
Route::get('/workspace/modules/{path}', function (Request $request, string $path): RedirectResponse {
    $query = $request->query();
    if (! isset($query['workspace']) || $query['workspace'] === '') {
        $key = WorkspaceRegistry::workspaceKeyForUser($request->user());
        if ($key !== null) {
            $query = ['workspace' => $key, ...$query];
        }
    }

    return redirect()->to('/'.$path.($query === [] ? '' : '?'.http_build_query($query)), 301);
})->where('path', '.+')->name('school-admin.workspace.legacy');
