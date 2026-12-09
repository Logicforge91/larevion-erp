<?php

use App\Http\Controllers\OperationsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal,accountant,hr'])->group(function (): void {
    Route::get('/school-admin/modules/settings/users', [OperationsController::class, 'show'])
        ->middleware('auth')
        ->defaults('module', 'settings')
        ->defaults('screen', 'users')
        ->name('school-admin.users.index');
    Route::post('/school-admin/modules/settings/users', [OperationsController::class, 'storeUser'])
        ->middleware('auth')
        ->name('school-admin.users.store');
    Route::patch('/school-admin/modules/settings/users/{user}', [OperationsController::class, 'updateUserStatus'])
        ->whereNumber('user')
        ->middleware('auth')
        ->name('school-admin.users.status');
    Route::get('/school-admin/modules/{module}', [OperationsController::class, 'index'])
        ->whereIn('module', OperationsController::modules())
        ->name('school-admin.operations.index');
    Route::get('/school-admin/modules/{module}/{screen}', [OperationsController::class, 'show'])
        ->whereIn('module', OperationsController::modules())
        ->where('screen', '[a-z0-9-]+')
        ->name('school-admin.operations.screen');
});
