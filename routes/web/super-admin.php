<?php

use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\VendorController;
use Illuminate\Support\Facades\Route;

Route::redirect('/super-admin/schools', '/schools')->name('super-admin.schools');
Route::post('/super-admin/vendor-school-assignments/{assignment}/approve', [VendorController::class, 'approveSchoolAssignment'])
    ->middleware(['auth', 'role:super_admin'])
    ->name('super-admin.vendor-school-assignments.approve');
Route::post('/super-admin/vendor-school-assignments/{assignment}/reject', [VendorController::class, 'rejectSchoolAssignment'])
    ->middleware(['auth', 'role:super_admin'])
    ->name('super-admin.vendor-school-assignments.reject');

Route::get('/super-admin/{module}', [SuperAdminController::class, 'show'])->middleware(['auth', 'role:super_admin'])->whereIn('module', [
    'create-school', 'school-details', 'branches', 'school-approvals', 'plans', 'subscriptions', 'invoices', 'transactions', 'coupons',
    'vendors', 'vendor-approvals', 'categories', 'commissions', 'settlements', 'products', 'orders', 'returns', 'refunds',
    'users', 'roles-permissions', 'support-tickets', 'audit-logs', 'notifications', 'settings',
])->name('super-admin.module');
