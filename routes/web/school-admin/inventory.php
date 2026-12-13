<?php

use App\Http\Controllers\InventoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,super_admin,principal,accountant', 'subscription.module', 'module.permission:inventory'])->group(function (): void {
    Route::post('/workspace/modules/inventory/categories', [InventoryController::class, 'storeCategory'])
        ->middleware('permission:inventory.create')->name('school-admin.inventory.categories.store');
    Route::patch('/workspace/modules/inventory/categories/{category}', [InventoryController::class, 'updateCategory'])
        ->whereNumber('category')->middleware('permission:inventory.update')->name('school-admin.inventory.categories.update');

    Route::post('/workspace/modules/inventory/warehouses', [InventoryController::class, 'storeWarehouse'])
        ->middleware('permission:inventory.create')->name('school-admin.inventory.warehouses.store');
    Route::patch('/workspace/modules/inventory/warehouses/{warehouse}', [InventoryController::class, 'updateWarehouse'])
        ->whereNumber('warehouse')->middleware('permission:inventory.update')->name('school-admin.inventory.warehouses.update');

    Route::post('/workspace/modules/inventory/suppliers', [InventoryController::class, 'storeSupplier'])
        ->middleware('permission:inventory.create')->name('school-admin.inventory.suppliers.store');
    Route::patch('/workspace/modules/inventory/suppliers/{supplier}', [InventoryController::class, 'updateSupplier'])
        ->whereNumber('supplier')->middleware('permission:inventory.update')->name('school-admin.inventory.suppliers.update');

    Route::post('/workspace/modules/inventory/items', [InventoryController::class, 'storeItem'])
        ->middleware('permission:inventory.create')->name('school-admin.inventory.items.store');
    Route::patch('/workspace/modules/inventory/items/{item}', [InventoryController::class, 'updateItem'])
        ->whereNumber('item')->middleware('permission:inventory.update')->name('school-admin.inventory.items.update');
    Route::post('/workspace/modules/inventory/items/{item}/movements', [InventoryController::class, 'recordMovement'])
        ->whereNumber('item')->middleware('permission:inventory.create')->name('school-admin.inventory.movements.store');

    Route::post('/workspace/modules/inventory/purchase-orders', [InventoryController::class, 'storePurchaseOrder'])
        ->middleware('permission:inventory.create')->name('school-admin.inventory.purchase-orders.store');
    Route::post('/workspace/modules/inventory/purchase-orders/{order}/approve', [InventoryController::class, 'approvePurchaseOrder'])
        ->whereNumber('order')->middleware('permission:inventory.update')->name('school-admin.inventory.purchase-orders.approve');
    Route::post('/workspace/modules/inventory/purchase-orders/{order}/cancel', [InventoryController::class, 'cancelPurchaseOrder'])
        ->whereNumber('order')->middleware('permission:inventory.update')->name('school-admin.inventory.purchase-orders.cancel');
    Route::post('/workspace/modules/inventory/purchase-orders/{order}/receive', [InventoryController::class, 'receivePurchaseOrder'])
        ->whereNumber('order')->middleware('permission:inventory.create')->name('school-admin.inventory.purchase-orders.receive');

    Route::post('/workspace/modules/inventory/assets', [InventoryController::class, 'storeAsset'])
        ->middleware('permission:inventory.create')->name('school-admin.inventory.assets.store');
    Route::patch('/workspace/modules/inventory/assets/{asset}', [InventoryController::class, 'updateAsset'])
        ->whereNumber('asset')->middleware('permission:inventory.update')->name('school-admin.inventory.assets.update');
    Route::post('/workspace/modules/inventory/assets/{asset}/assign', [InventoryController::class, 'assignAsset'])
        ->whereNumber('asset')->middleware('permission:inventory.update')->name('school-admin.inventory.assets.assign');
    Route::post('/workspace/modules/inventory/assets/{asset}/release', [InventoryController::class, 'releaseAsset'])
        ->whereNumber('asset')->middleware('permission:inventory.update')->name('school-admin.inventory.assets.release');
});
