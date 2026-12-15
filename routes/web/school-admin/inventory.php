<?php

use App\Http\Controllers\InventoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,super_admin,principal,accountant', 'subscription.module', 'module.permission:inventory'])->group(function (): void {
    Route::post('/inventory/categories', [InventoryController::class, 'storeCategory'])
        ->middleware('permission')->name('school-admin.inventory.categories.store');
    Route::patch('/inventory/categories/{category}', [InventoryController::class, 'updateCategory'])
        ->whereNumber('category')->middleware('permission')->name('school-admin.inventory.categories.update');

    Route::post('/inventory/warehouses', [InventoryController::class, 'storeWarehouse'])
        ->middleware('permission')->name('school-admin.inventory.warehouses.store');
    Route::patch('/inventory/warehouses/{warehouse}', [InventoryController::class, 'updateWarehouse'])
        ->whereNumber('warehouse')->middleware('permission')->name('school-admin.inventory.warehouses.update');

    Route::post('/inventory/suppliers', [InventoryController::class, 'storeSupplier'])
        ->middleware('permission')->name('school-admin.inventory.suppliers.store');
    Route::patch('/inventory/suppliers/{supplier}', [InventoryController::class, 'updateSupplier'])
        ->whereNumber('supplier')->middleware('permission')->name('school-admin.inventory.suppliers.update');

    Route::post('/inventory/items', [InventoryController::class, 'storeItem'])
        ->middleware('permission')->name('school-admin.inventory.items.store');
    Route::patch('/inventory/items/{item}', [InventoryController::class, 'updateItem'])
        ->whereNumber('item')->middleware('permission')->name('school-admin.inventory.items.update');
    Route::post('/inventory/items/{item}/movements', [InventoryController::class, 'recordMovement'])
        ->whereNumber('item')->middleware('permission')->name('school-admin.inventory.movements.store');

    Route::post('/inventory/purchase-orders', [InventoryController::class, 'storePurchaseOrder'])
        ->middleware('permission')->name('school-admin.inventory.purchase-orders.store');
    Route::post('/inventory/purchase-orders/{order}/approve', [InventoryController::class, 'approvePurchaseOrder'])
        ->whereNumber('order')->middleware('permission')->name('school-admin.inventory.purchase-orders.approve');
    Route::post('/inventory/purchase-orders/{order}/cancel', [InventoryController::class, 'cancelPurchaseOrder'])
        ->whereNumber('order')->middleware('permission')->name('school-admin.inventory.purchase-orders.cancel');
    Route::post('/inventory/purchase-orders/{order}/receive', [InventoryController::class, 'receivePurchaseOrder'])
        ->whereNumber('order')->middleware('permission')->name('school-admin.inventory.purchase-orders.receive');

    Route::post('/inventory/assets', [InventoryController::class, 'storeAsset'])
        ->middleware('permission')->name('school-admin.inventory.assets.store');
    Route::patch('/inventory/assets/{asset}', [InventoryController::class, 'updateAsset'])
        ->whereNumber('asset')->middleware('permission')->name('school-admin.inventory.assets.update');
    Route::post('/inventory/assets/{asset}/assign', [InventoryController::class, 'assignAsset'])
        ->whereNumber('asset')->middleware('permission')->name('school-admin.inventory.assets.assign');
    Route::post('/inventory/assets/{asset}/release', [InventoryController::class, 'releaseAsset'])
        ->whereNumber('asset')->middleware('permission')->name('school-admin.inventory.assets.release');
});
