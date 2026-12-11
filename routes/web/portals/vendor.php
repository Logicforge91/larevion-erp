<?php

use App\Http\Controllers\VendorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:vendor', 'vendor.access', 'permission:marketplace.view'])->group(function (): void {
    Route::get('/vendor', [VendorController::class, 'index'])->name('vendor.dashboard');
    Route::get('/vendor/{screen}', [VendorController::class, 'show'])
        ->whereIn('screen', VendorController::screens())
        ->name('vendor.screen');
    Route::post('/vendor/products', [VendorController::class, 'storeProduct'])->middleware('permission:marketplace.products.create')->name('vendor.products.store');
    Route::post('/vendor/inventory-adjustments', [VendorController::class, 'adjustStock'])->middleware('permission:marketplace.products.update')->name('vendor.inventory-adjustments.store');
    Route::post('/vendor/school-assignments', [VendorController::class, 'requestSchoolAssignment'])->middleware('permission:marketplace.vendor.manage')->name('vendor.school-assignments.store');
    Route::post('/vendor/product-school-mappings', [VendorController::class, 'storeProductSchoolMapping'])->middleware('permission:marketplace.vendor.manage')->name('vendor.product-school-mappings.store');
    Route::patch('/vendor/order-items/{item}', [VendorController::class, 'updateOrderItem'])->middleware('permission:marketplace.orders.update')->name('vendor.order-items.update');
    Route::put('/vendor/profile', [VendorController::class, 'updateProfile'])->middleware('permission:marketplace.vendor.manage')->name('vendor.profile.update');
    Route::put('/vendor/bank-details', [VendorController::class, 'updateBankDetails'])->middleware('permission:marketplace.vendor.manage')->name('vendor.bank-details.update');
});
