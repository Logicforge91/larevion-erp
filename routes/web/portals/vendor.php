<?php

use App\Http\Controllers\VendorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:vendor', 'vendor.access'])->group(function (): void {
    Route::get('/vendor', [VendorController::class, 'index'])->name('vendor.dashboard');
    Route::get('/vendor/{screen}', [VendorController::class, 'show'])
        ->whereIn('screen', VendorController::screens())
        ->name('vendor.screen');
    Route::post('/vendor/products', [VendorController::class, 'storeProduct'])->name('vendor.products.store');
    Route::post('/vendor/inventory-adjustments', [VendorController::class, 'adjustStock'])->name('vendor.inventory-adjustments.store');
    Route::post('/vendor/school-assignments', [VendorController::class, 'requestSchoolAssignment'])->name('vendor.school-assignments.store');
    Route::post('/vendor/product-school-mappings', [VendorController::class, 'storeProductSchoolMapping'])->name('vendor.product-school-mappings.store');
    Route::patch('/vendor/order-items/{item}', [VendorController::class, 'updateOrderItem'])->name('vendor.order-items.update');
    Route::put('/vendor/profile', [VendorController::class, 'updateProfile'])->name('vendor.profile.update');
    Route::put('/vendor/bank-details', [VendorController::class, 'updateBankDetails'])->name('vendor.bank-details.update');
});
