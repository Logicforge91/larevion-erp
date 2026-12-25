<?php

use App\Http\Controllers\Platform\AccessControlController;
use App\Http\Controllers\Platform\PerformanceController;
use App\Http\Controllers\Platform\SubscriptionController;
use App\Http\Controllers\Platform\SubscriptionPlanController;
use App\Http\Controllers\Platform\SystemMaintenanceController;
use App\Http\Controllers\SchoolManagementController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\TablePreferenceController;
use App\Http\Controllers\TenantDirectoryController;
use App\Http\Controllers\VendorController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Canonical platform schools directory: GET /schools?workspace=platform
// (route name `website.schools`, dispatched in HomeController@page because
// the public marketing page shares /schools). The write routes below keep
// the super-admin.schools.* names and the centralized platform.permission guard.
Route::post('/schools', [SuperAdminController::class, 'storeSchool'])
    ->middleware(['auth', 'platform.permission'])
    ->name('super-admin.schools.store');
Route::post('/schools/directory', [SuperAdminController::class, 'storeDirectorySchool'])
    ->middleware(['auth', 'platform.permission'])
    ->name('super-admin.schools.directory.store');
Route::post('/schools/import', [SuperAdminController::class, 'importSchools'])
    ->middleware(['auth', 'platform.permission'])
    ->name('super-admin.schools.import');
Route::get('/schools/export', [SchoolManagementController::class, 'export'])
    ->middleware(['auth', 'platform.permission'])
    ->name('super-admin.schools.export');
Route::patch('/schools/{id}', [SuperAdminController::class, 'updateSchool'])
    ->middleware(['auth', 'platform.permission'])
    ->whereNumber('id')
    ->name('super-admin.schools.update');
Route::delete('/schools/{id}', [SuperAdminController::class, 'destroySchool'])
    ->middleware(['auth', 'platform.permission'])
    ->whereNumber('id')
    ->name('super-admin.schools.destroy');
Route::post('/schools/bulk', [SuperAdminController::class, 'bulkSchoolAction'])
    ->middleware(['auth', 'platform.permission'])
    ->name('super-admin.schools.bulk');
Route::post('/schools/{id}/approve', [SuperAdminController::class, 'approveSchool'])
    ->middleware(['auth', 'platform.permission'])
    ->whereNumber('id')
    ->name('super-admin.schools.approve');
Route::post('/schools/{id}/reject', [SuperAdminController::class, 'rejectSchool'])
    ->middleware(['auth', 'platform.permission'])
    ->whereNumber('id')
    ->name('super-admin.schools.reject');
Route::post('/schools/{id}/documents/{document}/review', [SuperAdminController::class, 'reviewSchoolDocument'])
    ->middleware(['auth', 'platform.permission'])
    ->whereNumber(['id', 'document'])
    ->name('super-admin.schools.documents.review');
Route::post('/plans', [SubscriptionPlanController::class, 'store'])
    ->middleware(['auth', 'platform.permission'])
    ->name('super-admin.plans.store');
Route::patch('/plans/{plan}', [SubscriptionPlanController::class, 'update'])
    ->middleware(['auth', 'platform.permission'])
    ->whereNumber('plan')
    ->name('super-admin.plans.update');
Route::delete('/plans/{plan}', [SubscriptionPlanController::class, 'destroy'])
    ->middleware(['auth', 'platform.permission'])
    ->whereNumber('plan')
    ->name('super-admin.plans.destroy');
Route::post('/vendor-school-assignments/{assignment}/approve', [VendorController::class, 'approveSchoolAssignment'])
    ->middleware(['auth', 'platform.permission'])
    ->name('super-admin.vendor-school-assignments.approve');
Route::post('/vendor-school-assignments/{assignment}/reject', [VendorController::class, 'rejectSchoolAssignment'])
    ->middleware(['auth', 'platform.permission'])
    ->name('super-admin.vendor-school-assignments.reject');

Route::get('/system/performance', [PerformanceController::class, 'index'])
    ->middleware(['auth', 'super.admin'])
    ->name('super-admin.performance');

Route::middleware(['auth', 'platform.permission'])->group(function (): void {
    Route::post('/tables/{table}/saved-filters', [TablePreferenceController::class, 'store'])
        ->where('table', '[a-z0-9-]+')
        ->name('tables.saved-filters.store');
    Route::delete('/tables/{table}/saved-filters/{key}', [TablePreferenceController::class, 'destroy'])
        ->where('table', '[a-z0-9-]+')
        ->where('key', '[a-z0-9-]+')
        ->name('tables.saved-filters.destroy');
    Route::post('/system-settings/cache/clear', [SystemMaintenanceController::class, 'clearCache'])->name('super-admin.system-settings.cache.clear');
    Route::patch('/access/menu-permission', [AccessControlController::class, 'updateMenuPermission'])->name('super-admin.menu-permission.update');
    Route::patch('/access/endpoint', [AccessControlController::class, 'updateEndpoint'])->name('super-admin.endpoint.update');
    Route::patch('/roles/{id}/menus', [AccessControlController::class, 'updateMenus'])->whereNumber('id')->name('super-admin.roles.menus');
    Route::post('/roles', [AccessControlController::class, 'saveRole'])->name('super-admin.roles.store');
    Route::patch('/roles/{id}', [AccessControlController::class, 'saveRole'])->whereNumber('id')->name('super-admin.roles.update');
    Route::delete('/roles/{id}', [AccessControlController::class, 'deleteRole'])->whereNumber('id')->name('super-admin.roles.destroy');
    Route::post('/permissions', [AccessControlController::class, 'savePermission'])->name('super-admin.permissions.store');
    Route::patch('/permissions/{id}', [AccessControlController::class, 'savePermission'])->whereNumber('id')->name('super-admin.permissions.update');
    Route::delete('/permissions/{id}', [AccessControlController::class, 'deletePermission'])->whereNumber('id')->name('super-admin.permissions.destroy');
    Route::post('/branches', [SuperAdminController::class, 'storeBranch'])->name('super-admin.branches.store');
    Route::patch('/branches/{id}', [SuperAdminController::class, 'updateBranch'])->whereNumber('id')->name('super-admin.branches.update');
    Route::delete('/branches/{id}', [SuperAdminController::class, 'destroyBranch'])->whereNumber('id')->name('super-admin.branches.destroy');
    Route::post('/users', [SuperAdminController::class, 'storeUser'])->name('super-admin.users.store');
    Route::patch('/users/{id}/status', [SuperAdminController::class, 'updateUserStatus'])->whereNumber('id')->name('super-admin.users.status');
    Route::post('/subscriptions/{id}/cancel', [SubscriptionController::class, 'cancel'])->whereNumber('id')->name('super-admin.subscriptions.cancel');
    Route::patch('/subscriptions/{id}/plan', [SubscriptionController::class, 'changePlan'])->whereNumber('id')->name('super-admin.subscriptions.plan.update');
    Route::post('/coupons', [SuperAdminController::class, 'storeCoupon'])->name('super-admin.coupons.store');
    Route::patch('/coupons/{id}', [SuperAdminController::class, 'updateCoupon'])->whereNumber('id')->name('super-admin.coupons.update');
    Route::delete('/coupons/{id}', [SuperAdminController::class, 'destroyCoupon'])->whereNumber('id')->name('super-admin.coupons.destroy');
    Route::post('/categories', [SuperAdminController::class, 'storeCategory'])->name('super-admin.categories.store');
    Route::patch('/categories/{id}', [SuperAdminController::class, 'updateCategory'])->whereNumber('id')->name('super-admin.categories.update');
    Route::delete('/categories/{id}', [SuperAdminController::class, 'destroyCategory'])->whereNumber('id')->name('super-admin.categories.destroy');
    Route::post('/commissions', [SuperAdminController::class, 'storeCommission'])->name('super-admin.commissions.store');
    Route::patch('/commissions/{id}', [SuperAdminController::class, 'updateCommission'])->whereNumber('id')->name('super-admin.commissions.update');
    Route::delete('/commissions/{id}', [SuperAdminController::class, 'destroyCommission'])->whereNumber('id')->name('super-admin.commissions.destroy');
    Route::post('/tenants', [TenantDirectoryController::class, 'store'])->name('super-admin.tenants.store');
    Route::patch('/tenants/{tenant}', [TenantDirectoryController::class, 'update'])->name('super-admin.tenants.update');
    Route::post('/tenants/{tenant}/domains/{domain}/verify', [TenantDirectoryController::class, 'verifyDomain'])->whereNumber(['tenant', 'domain'])->name('super-admin.tenants.domains.verify');
    Route::post('/tenants/{tenant}/activate', [TenantDirectoryController::class, 'activate'])->name('super-admin.tenants.activate');
    Route::post('/tenants/{tenant}/suspend', [TenantDirectoryController::class, 'suspend'])->name('super-admin.tenants.suspend');
});

// GET /{module} (name: super-admin.module) is registered once in
// routes/web/school-admin/operations.php as the unified workspace
// dispatcher: OperationsController@index renders platform modules via
// ?workspace=platform and school operations modules otherwise. A second
// /{module} registration here would replace it (same method + URI).

// Legacy bookmark compatibility: /platform/schools -> /schools?workspace=platform
Route::get('/platform/schools', function (Request $request): RedirectResponse {
    $query = $request->query();
    $openCreate = array_key_exists('create', $query);
    unset($query['workspace'], $query['create']);

    $redirect = redirect()->to('/schools?'.http_build_query(['workspace' => 'platform', ...$query]), 301);

    return $openCreate ? $redirect->with('open_school_create', true) : $redirect;
})->name('super-admin.schools.legacy');
