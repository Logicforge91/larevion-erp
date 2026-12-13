<?php

use App\Http\Controllers\Api\V1\InventoryManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/inventory')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [InventoryManagementController::class, 'dashboard'])->middleware('permission:inventory.view');

    Route::get('/categories', [InventoryManagementController::class, 'categories'])->middleware('permission:inventory.view');
    Route::post('/categories', [InventoryManagementController::class, 'storeCategory'])->middleware('permission:inventory.create');
    Route::patch('/categories/{id}', [InventoryManagementController::class, 'updateCategory'])->whereNumber('id')->middleware('permission:inventory.update');

    Route::get('/warehouses', [InventoryManagementController::class, 'warehouses'])->middleware('permission:inventory.view');
    Route::post('/warehouses', [InventoryManagementController::class, 'storeWarehouse'])->middleware('permission:inventory.create');
    Route::patch('/warehouses/{id}', [InventoryManagementController::class, 'updateWarehouse'])->whereNumber('id')->middleware('permission:inventory.update');

    Route::get('/suppliers', [InventoryManagementController::class, 'suppliers'])->middleware('permission:inventory.view');
    Route::post('/suppliers', [InventoryManagementController::class, 'storeSupplier'])->middleware('permission:inventory.create');
    Route::patch('/suppliers/{id}', [InventoryManagementController::class, 'updateSupplier'])->whereNumber('id')->middleware('permission:inventory.update');

    Route::get('/items', [InventoryManagementController::class, 'items'])->middleware('permission:inventory.view');
    Route::post('/items', [InventoryManagementController::class, 'storeItem'])->middleware('permission:inventory.create');
    Route::patch('/items/{id}', [InventoryManagementController::class, 'updateItem'])->whereNumber('id')->middleware('permission:inventory.update');

    Route::get('/movements', [InventoryManagementController::class, 'movements'])->middleware('permission:inventory.view');
    Route::post('/items/{id}/movements', [InventoryManagementController::class, 'storeMovement'])->whereNumber('id')->middleware('permission:inventory.create');

    Route::get('/purchase-orders', [InventoryManagementController::class, 'purchaseOrders'])->middleware('permission:inventory.view');
    Route::get('/purchase-orders/{id}', [InventoryManagementController::class, 'showPurchaseOrder'])->whereNumber('id')->middleware('permission:inventory.view');
    Route::post('/purchase-orders', [InventoryManagementController::class, 'storePurchaseOrder'])->middleware('permission:inventory.create');
    Route::post('/purchase-orders/{id}/approve', [InventoryManagementController::class, 'approvePurchaseOrder'])->whereNumber('id')->middleware('permission:inventory.update');
    Route::post('/purchase-orders/{id}/cancel', [InventoryManagementController::class, 'cancelPurchaseOrder'])->whereNumber('id')->middleware('permission:inventory.update');
    Route::post('/purchase-orders/{id}/receive', [InventoryManagementController::class, 'receivePurchaseOrder'])->whereNumber('id')->middleware('permission:inventory.create');

    Route::get('/assets', [InventoryManagementController::class, 'assets'])->middleware('permission:inventory.view');
    Route::post('/assets', [InventoryManagementController::class, 'storeAsset'])->middleware('permission:inventory.create');
    Route::patch('/assets/{id}', [InventoryManagementController::class, 'updateAsset'])->whereNumber('id')->middleware('permission:inventory.update');
    Route::post('/assets/{id}/assign', [InventoryManagementController::class, 'assignAsset'])->whereNumber('id')->middleware('permission:inventory.update');
    Route::post('/assets/{id}/release', [InventoryManagementController::class, 'releaseAsset'])->whereNumber('id')->middleware('permission:inventory.update');
});
