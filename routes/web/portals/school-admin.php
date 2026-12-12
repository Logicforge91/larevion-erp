<?php

use App\Http\Controllers\SchoolAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/workspace', [SchoolAdminController::class, 'index'])
    ->middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,librarian,transport_manager,super_admin', 'permission:dashboard.view'])
    ->name('school-admin.dashboard');

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'permission:dashboard.view'])->group(function (): void {
    Route::get('/school-owner', [SchoolAdminController::class, 'index'])
        ->defaults('workspaceRole', 'school_owner')
        ->middleware('role:school_owner')
        ->name('school-owner.dashboard');
    Route::get('/librarian', [SchoolAdminController::class, 'index'])
        ->defaults('workspaceRole', 'librarian')
        ->middleware('role:librarian')
        ->name('librarian.portal');
    Route::get('/transport-manager', [SchoolAdminController::class, 'index'])
        ->defaults('workspaceRole', 'transport_manager')
        ->middleware('role:transport_manager')
        ->name('transport-manager.portal');
});
