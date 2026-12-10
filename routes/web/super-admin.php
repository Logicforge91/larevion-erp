<?php

use App\Http\Controllers\SchoolManagementController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\TenantDirectoryController;
use App\Http\Controllers\VendorController;
use Illuminate\Support\Facades\Route;

Route::get('/super-admin/schools', [SchoolManagementController::class, 'index'])
    ->middleware(['auth', 'role:super_admin'])
    ->name('super-admin.schools');
Route::post('/super-admin/schools', [SuperAdminController::class, 'storeSchool'])
    ->middleware(['auth', 'role:super_admin'])
    ->name('super-admin.schools.store');
Route::post('/super-admin/schools/{id}/approve', [SuperAdminController::class, 'approveSchool'])
    ->middleware(['auth', 'role:super_admin'])
    ->whereNumber('id')
    ->name('super-admin.schools.approve');
Route::post('/super-admin/schools/{id}/reject', [SuperAdminController::class, 'rejectSchool'])
    ->middleware(['auth', 'role:super_admin'])
    ->whereNumber('id')
    ->name('super-admin.schools.reject');
Route::post('/super-admin/schools/{id}/documents/{document}/review', [SuperAdminController::class, 'reviewSchoolDocument'])
    ->middleware(['auth', 'role:super_admin'])
    ->whereNumber(['id', 'document'])
    ->name('super-admin.schools.documents.review');
Route::post('/super-admin/plans', [SuperAdminController::class, 'storePlan'])
    ->middleware(['auth', 'role:super_admin'])
    ->name('super-admin.plans.store');
Route::patch('/super-admin/plans/{plan}', [SuperAdminController::class, 'updatePlan'])
    ->middleware(['auth', 'role:super_admin'])
    ->whereNumber('plan')
    ->name('super-admin.plans.update');
Route::delete('/super-admin/plans/{plan}', [SuperAdminController::class, 'destroyPlan'])
    ->middleware(['auth', 'role:super_admin'])
    ->whereNumber('plan')
    ->name('super-admin.plans.destroy');
Route::post('/super-admin/vendor-school-assignments/{assignment}/approve', [VendorController::class, 'approveSchoolAssignment'])
    ->middleware(['auth', 'role:super_admin'])
    ->name('super-admin.vendor-school-assignments.approve');
Route::post('/super-admin/vendor-school-assignments/{assignment}/reject', [VendorController::class, 'rejectSchoolAssignment'])
    ->middleware(['auth', 'role:super_admin'])
    ->name('super-admin.vendor-school-assignments.reject');

Route::middleware(['auth', 'role:super_admin'])->group(function (): void {
    Route::post('/super-admin/tenants', [TenantDirectoryController::class, 'store'])->name('super-admin.tenants.store');
    Route::patch('/super-admin/tenants/{tenant}', [TenantDirectoryController::class, 'update'])->name('super-admin.tenants.update');
    Route::post('/super-admin/tenants/{tenant}/domains/{domain}/verify', [TenantDirectoryController::class, 'verifyDomain'])->whereNumber(['tenant', 'domain'])->name('super-admin.tenants.domains.verify');
    Route::post('/super-admin/tenants/{tenant}/activate', [TenantDirectoryController::class, 'activate'])->name('super-admin.tenants.activate');
    Route::post('/super-admin/tenants/{tenant}/suspend', [TenantDirectoryController::class, 'suspend'])->name('super-admin.tenants.suspend');
});

Route::get('/super-admin/{module}', [SuperAdminController::class, 'show'])->middleware(['auth', 'role:super_admin'])->whereIn('module', [
    'create-school', 'school-details', 'branches', 'school-approvals', 'tenants', 'plans', 'subscriptions', 'invoices', 'transactions', 'coupons',
    'vendors', 'vendor-approvals', 'categories', 'commissions', 'settlements', 'products', 'orders', 'returns', 'refunds',
    'users', 'roles-permissions', 'support-tickets', 'audit-logs', 'notifications', 'settings',
])->name('super-admin.module');
