<?php

use App\Http\Controllers\OperationsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,librarian,transport_manager,super_admin,principal,accountant,hr', 'subscription.module'])->group(function (): void {
    Route::get('/workspace/modules/settings/users', [OperationsController::class, 'show'])
        ->middleware(['auth', 'permission:settings.view', 'module.permission:settings'])
        ->defaults('module', 'settings')
        ->defaults('screen', 'users')
        ->name('school-admin.users.index');
    Route::post('/workspace/modules/settings/users', [OperationsController::class, 'storeUser'])
        ->middleware(['auth', 'permission:users.invite', 'module.permission:settings'])
        ->name('school-admin.users.store');
    Route::post('/workspace/modules/settings/branches', [OperationsController::class, 'storeBranch'])
        ->middleware(['auth', 'permission:settings.update', 'module.permission:settings'])
        ->name('school-admin.branches.store');
    Route::patch('/workspace/modules/settings/branches/{branch}', [OperationsController::class, 'updateBranch'])
        ->whereNumber('branch')
        ->middleware(['auth', 'permission:settings.update', 'module.permission:settings'])
        ->name('school-admin.branches.update');
    Route::delete('/workspace/modules/settings/branches/{branch}', [OperationsController::class, 'destroyBranch'])
        ->whereNumber('branch')
        ->middleware(['auth', 'permission:settings.update', 'module.permission:settings'])
        ->name('school-admin.branches.destroy');
    Route::post('/workspace/modules/hr/departments', [OperationsController::class, 'storeDepartment'])
        ->middleware(['auth', 'permission:settings.update', 'module.permission:hr'])
        ->name('school-admin.departments.store');
    Route::patch('/workspace/modules/hr/departments/{department}', [OperationsController::class, 'updateDepartment'])
        ->whereNumber('department')
        ->middleware(['auth', 'permission:settings.update', 'module.permission:hr'])
        ->name('school-admin.departments.update');
    Route::delete('/workspace/modules/hr/departments/{department}', [OperationsController::class, 'destroyDepartment'])
        ->whereNumber('department')
        ->middleware(['auth', 'permission:settings.update', 'module.permission:hr'])
        ->name('school-admin.departments.destroy');
    Route::patch('/workspace/modules/settings/profile', [OperationsController::class, 'updateSchoolProfile'])
        ->middleware(['auth', 'permission:settings.update', 'module.permission:settings'])
        ->name('school-admin.school-profile.update');
    Route::post('/workspace/modules/settings/branding', [OperationsController::class, 'updateBranding'])
        ->middleware(['auth', 'permission:settings.update', 'module.permission:settings'])
        ->name('school-admin.branding.update');
    Route::patch('/workspace/modules/settings/{screen}', [OperationsController::class, 'updateSchoolSettings'])
        ->whereIn('screen', ['general', 'academic', 'notifications', 'security'])
        ->middleware(['auth', 'permission:settings.update', 'module.permission:settings'])
        ->name('school-admin.settings.update');
    Route::patch('/workspace/modules/settings/users/{user}', [OperationsController::class, 'updateUserStatus'])
        ->whereNumber('user')
        ->middleware(['auth', 'permission:settings.update', 'module.permission:settings'])
        ->name('school-admin.users.status');
    Route::post('/workspace/modules/settings/roles', [OperationsController::class, 'createRole'])
        ->middleware(['auth', 'permission:roles.manage', 'module.permission:settings'])
        ->name('school-admin.roles.store');
    Route::put('/workspace/modules/settings/roles/{role}/permissions', [OperationsController::class, 'updateRolePermissions'])
        ->whereNumber('role')
        ->middleware(['auth', 'permission:roles.manage', 'module.permission:settings'])
        ->name('school-admin.roles.permissions');
    Route::put('/workspace/modules/settings/users/{user}/roles', [OperationsController::class, 'assignUserRoles'])
        ->whereNumber('user')
        ->middleware(['auth', 'permission:users.assign_roles', 'module.permission:settings'])
        ->name('school-admin.users.roles');
    Route::post('/workspace/modules/{module}/{screen}/records/import', [OperationsController::class, 'importRecords'])
        ->whereIn('module', OperationsController::modules())
        ->where('screen', '[a-z0-9-]+')
        ->middleware('module.permission')
        ->name('school-admin.workspace.records.import');
    Route::post('/workspace/modules/{module}/{screen}/records/bulk', [OperationsController::class, 'bulkRecords'])
        ->whereIn('module', OperationsController::modules())
        ->where('screen', '[a-z0-9-]+')
        ->middleware('module.permission')
        ->name('school-admin.workspace.records.bulk');
    Route::post('/workspace/modules/{module}/{screen}/records', [OperationsController::class, 'storeRecord'])
        ->whereIn('module', OperationsController::modules())
        ->where('screen', '[a-z0-9-]+')
        ->middleware('module.permission')
        ->name('school-admin.workspace.records.store');
    Route::patch('/workspace/modules/{module}/{screen}/records/{record}', [OperationsController::class, 'updateRecord'])
        ->whereIn('module', OperationsController::modules())
        ->where('screen', '[a-z0-9-]+')
        ->whereNumber('record')
        ->middleware('module.permission')
        ->name('school-admin.workspace.records.update');
    Route::delete('/workspace/modules/{module}/{screen}/records/{record}', [OperationsController::class, 'destroyRecord'])
        ->whereIn('module', OperationsController::modules())
        ->where('screen', '[a-z0-9-]+')
        ->whereNumber('record')
        ->middleware('module.permission')
        ->name('school-admin.workspace.records.destroy');
    Route::get('/workspace/modules/{module}', [OperationsController::class, 'index'])
        ->whereIn('module', OperationsController::modules())
        ->middleware('module.permission')
        ->name('school-admin.operations.index');
    Route::get('/workspace/modules/{module}/{screen}', [OperationsController::class, 'show'])
        ->whereIn('module', OperationsController::modules())
        ->where('screen', '[a-z0-9-]+')
        ->middleware('module.permission')
        ->name('school-admin.operations.screen');
});
