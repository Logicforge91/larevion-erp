<?php

use App\Http\Controllers\Api\V1\InventoryManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/inventory')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [InventoryManagementController::class, 'dashboard'])->middleware('permission');

    Route::get('/categories', [InventoryManagementController::class, 'categories'])->middleware('permission');
    Route::post('/categories', [InventoryManagementController::class, 'storeCategory'])->middleware('permission');
    Route::patch('/categories/{id}', [InventoryManagementController::class, 'updateCategory'])->whereNumber('id')->middleware('permission');

    Route::get('/warehouses', [InventoryManagementController::class, 'warehouses'])->middleware('permission');
    Route::post('/warehouses', [InventoryManagementController::class, 'storeWarehouse'])->middleware('permission');
    Route::patch('/warehouses/{id}', [InventoryManagementController::class, 'updateWarehouse'])->whereNumber('id')->middleware('permission');

    Route::get('/suppliers', [InventoryManagementController::class, 'suppliers'])->middleware('permission');
    Route::post('/suppliers', [InventoryManagementController::class, 'storeSupplier'])->middleware('permission');
    Route::patch('/suppliers/{id}', [InventoryManagementController::class, 'updateSupplier'])->whereNumber('id')->middleware('permission');

    Route::get('/items', [InventoryManagementController::class, 'items'])->middleware('permission');
    Route::post('/items', [InventoryManagementController::class, 'storeItem'])->middleware('permission');
    Route::patch('/items/{id}', [InventoryManagementController::class, 'updateItem'])->whereNumber('id')->middleware('permission');

    Route::get('/movements', [InventoryManagementController::class, 'movements'])->middleware('permission');
    Route::post('/items/{id}/movements', [InventoryManagementController::class, 'storeMovement'])->whereNumber('id')->middleware('permission');

    Route::get('/purchase-orders', [InventoryManagementController::class, 'purchaseOrders'])->middleware('permission');
    Route::get('/purchase-orders/{id}', [InventoryManagementController::class, 'showPurchaseOrder'])->whereNumber('id')->middleware('permission');
    Route::post('/purchase-orders', [InventoryManagementController::class, 'storePurchaseOrder'])->middleware('permission');
    Route::post('/purchase-orders/{id}/approve', [InventoryManagementController::class, 'approvePurchaseOrder'])->whereNumber('id')->middleware('permission');
    Route::post('/purchase-orders/{id}/cancel', [InventoryManagementController::class, 'cancelPurchaseOrder'])->whereNumber('id')->middleware('permission');
    Route::post('/purchase-orders/{id}/receive', [InventoryManagementController::class, 'receivePurchaseOrder'])->whereNumber('id')->middleware('permission');

    Route::get('/assets', [InventoryManagementController::class, 'assets'])->middleware('permission');
    Route::post('/assets', [InventoryManagementController::class, 'storeAsset'])->middleware('permission');
    Route::patch('/assets/{id}', [InventoryManagementController::class, 'updateAsset'])->whereNumber('id')->middleware('permission');
    Route::post('/assets/{id}/assign', [InventoryManagementController::class, 'assignAsset'])->whereNumber('id')->middleware('permission');
    Route::post('/assets/{id}/release', [InventoryManagementController::class, 'releaseAsset'])->whereNumber('id')->middleware('permission');
});
