<?php

use App\Http\Controllers\Platform\AccessControlController;
use App\Http\Controllers\Platform\SubscriptionController;
use App\Http\Controllers\Platform\SubscriptionPlanController;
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
Route::post('/super-admin/schools/directory', [SuperAdminController::class, 'storeDirectorySchool'])
    ->middleware(['auth', 'role:super_admin'])
    ->name('super-admin.schools.directory.store');
Route::post('/super-admin/schools/import', [SuperAdminController::class, 'importSchools'])
    ->middleware(['auth', 'role:super_admin'])
    ->name('super-admin.schools.import');
Route::patch('/super-admin/schools/{id}', [SuperAdminController::class, 'updateSchool'])
    ->middleware(['auth', 'role:super_admin'])
    ->whereNumber('id')
    ->name('super-admin.schools.update');
Route::delete('/super-admin/schools/{id}', [SuperAdminController::class, 'destroySchool'])
    ->middleware(['auth', 'role:super_admin'])
    ->whereNumber('id')
    ->name('super-admin.schools.destroy');
Route::post('/super-admin/schools/bulk', [SuperAdminController::class, 'bulkSchoolAction'])
    ->middleware(['auth', 'role:super_admin'])
    ->name('super-admin.schools.bulk');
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
Route::post('/super-admin/plans', [SubscriptionPlanController::class, 'store'])
    ->middleware(['auth', 'role:super_admin'])
    ->name('super-admin.plans.store');
Route::patch('/super-admin/plans/{plan}', [SubscriptionPlanController::class, 'update'])
    ->middleware(['auth', 'role:super_admin'])
    ->whereNumber('plan')
    ->name('super-admin.plans.update');
Route::delete('/super-admin/plans/{plan}', [SubscriptionPlanController::class, 'destroy'])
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
    Route::patch('/super-admin/access/menu-permission', [AccessControlController::class, 'updateMenuPermission'])->name('super-admin.menu-permission.update');
    Route::patch('/super-admin/access/endpoint', [AccessControlController::class, 'updateEndpoint'])->name('super-admin.endpoint.update');
    Route::patch('/super-admin/roles/{id}/menus', [AccessControlController::class, 'updateMenus'])->whereNumber('id')->name('super-admin.roles.menus');
    Route::post('/super-admin/roles', [AccessControlController::class, 'saveRole'])->name('super-admin.roles.store');
    Route::patch('/super-admin/roles/{id}', [AccessControlController::class, 'saveRole'])->whereNumber('id')->name('super-admin.roles.update');
    Route::delete('/super-admin/roles/{id}', [AccessControlController::class, 'deleteRole'])->whereNumber('id')->name('super-admin.roles.destroy');
    Route::post('/super-admin/permissions', [AccessControlController::class, 'savePermission'])->name('super-admin.permissions.store');
    Route::patch('/super-admin/permissions/{id}', [AccessControlController::class, 'savePermission'])->whereNumber('id')->name('super-admin.permissions.update');
    Route::delete('/super-admin/permissions/{id}', [AccessControlController::class, 'deletePermission'])->whereNumber('id')->name('super-admin.permissions.destroy');
    Route::post('/super-admin/branches', [SuperAdminController::class, 'storeBranch'])->name('super-admin.branches.store');
    Route::patch('/super-admin/branches/{id}', [SuperAdminController::class, 'updateBranch'])->whereNumber('id')->name('super-admin.branches.update');
    Route::delete('/super-admin/branches/{id}', [SuperAdminController::class, 'destroyBranch'])->whereNumber('id')->name('super-admin.branches.destroy');
    Route::post('/super-admin/users', [SuperAdminController::class, 'storeUser'])->name('super-admin.users.store');
    Route::patch('/super-admin/users/{id}/status', [SuperAdminController::class, 'updateUserStatus'])->whereNumber('id')->name('super-admin.users.status');
    Route::post('/super-admin/subscriptions/{id}/cancel', [SubscriptionController::class, 'cancel'])->whereNumber('id')->name('super-admin.subscriptions.cancel');
    Route::patch('/super-admin/subscriptions/{id}/plan', [SubscriptionController::class, 'changePlan'])->whereNumber('id')->name('super-admin.subscriptions.plan.update');
    Route::post('/super-admin/coupons', [SuperAdminController::class, 'storeCoupon'])->name('super-admin.coupons.store');
    Route::patch('/super-admin/coupons/{id}', [SuperAdminController::class, 'updateCoupon'])->whereNumber('id')->name('super-admin.coupons.update');
    Route::delete('/super-admin/coupons/{id}', [SuperAdminController::class, 'destroyCoupon'])->whereNumber('id')->name('super-admin.coupons.destroy');
    Route::post('/super-admin/categories', [SuperAdminController::class, 'storeCategory'])->name('super-admin.categories.store');
    Route::patch('/super-admin/categories/{id}', [SuperAdminController::class, 'updateCategory'])->whereNumber('id')->name('super-admin.categories.update');
    Route::delete('/super-admin/categories/{id}', [SuperAdminController::class, 'destroyCategory'])->whereNumber('id')->name('super-admin.categories.destroy');
    Route::post('/super-admin/commissions', [SuperAdminController::class, 'storeCommission'])->name('super-admin.commissions.store');
    Route::patch('/super-admin/commissions/{id}', [SuperAdminController::class, 'updateCommission'])->whereNumber('id')->name('super-admin.commissions.update');
    Route::delete('/super-admin/commissions/{id}', [SuperAdminController::class, 'destroyCommission'])->whereNumber('id')->name('super-admin.commissions.destroy');
    Route::post('/super-admin/tenants', [TenantDirectoryController::class, 'store'])->name('super-admin.tenants.store');
    Route::patch('/super-admin/tenants/{tenant}', [TenantDirectoryController::class, 'update'])->name('super-admin.tenants.update');
    Route::post('/super-admin/tenants/{tenant}/domains/{domain}/verify', [TenantDirectoryController::class, 'verifyDomain'])->whereNumber(['tenant', 'domain'])->name('super-admin.tenants.domains.verify');
    Route::post('/super-admin/tenants/{tenant}/activate', [TenantDirectoryController::class, 'activate'])->name('super-admin.tenants.activate');
    Route::post('/super-admin/tenants/{tenant}/suspend', [TenantDirectoryController::class, 'suspend'])->name('super-admin.tenants.suspend');
});

Route::get('/super-admin/{module}', [SuperAdminController::class, 'show'])->middleware(['auth', 'role:super_admin'])->whereIn('module', [
    'create-school', 'school-details', 'branches', 'school-approvals', 'tenants', 'plans', 'subscriptions', 'invoices', 'transactions', 'coupons',
    'vendors', 'vendor-approvals', 'categories', 'commissions', 'settlements', 'products', 'orders', 'returns', 'refunds',
    'users', 'roles', 'permissions', 'roles-permissions', 'support-tickets', 'audit-logs', 'notifications', 'settings',
])->name('super-admin.module');
