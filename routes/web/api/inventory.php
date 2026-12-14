<?php

use App\Http\Controllers\Api\V1\InventoryManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/inventory')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member', 'permission'])->group(function (): void {
    Route::get('/dashboard', [InventoryManagementController::class, 'dashboard']);

    Route::get('/categories', [InventoryManagementController::class, 'categories']);
    Route::post('/categories', [InventoryManagementController::class, 'storeCategory']);
    Route::patch('/categories/{id}', [InventoryManagementController::class, 'updateCategory'])->whereNumber('id');

    Route::get('/warehouses', [InventoryManagementController::class, 'warehouses']);
    Route::post('/warehouses', [InventoryManagementController::class, 'storeWarehouse']);
    Route::patch('/warehouses/{id}', [InventoryManagementController::class, 'updateWarehouse'])->whereNumber('id');

    Route::get('/suppliers', [InventoryManagementController::class, 'suppliers']);
    Route::post('/suppliers', [InventoryManagementController::class, 'storeSupplier']);
    Route::patch('/suppliers/{id}', [InventoryManagementController::class, 'updateSupplier'])->whereNumber('id');

    Route::get('/items', [InventoryManagementController::class, 'items']);
    Route::post('/items', [InventoryManagementController::class, 'storeItem']);
    Route::patch('/items/{id}', [InventoryManagementController::class, 'updateItem'])->whereNumber('id');

    Route::get('/movements', [InventoryManagementController::class, 'movements']);
    Route::post('/items/{id}/movements', [InventoryManagementController::class, 'storeMovement'])->whereNumber('id');

    Route::get('/purchase-orders', [InventoryManagementController::class, 'purchaseOrders']);
    Route::get('/purchase-orders/{id}', [InventoryManagementController::class, 'showPurchaseOrder'])->whereNumber('id');
    Route::post('/purchase-orders', [InventoryManagementController::class, 'storePurchaseOrder']);
    Route::post('/purchase-orders/{id}/approve', [InventoryManagementController::class, 'approvePurchaseOrder'])->whereNumber('id');
    Route::post('/purchase-orders/{id}/cancel', [InventoryManagementController::class, 'cancelPurchaseOrder'])->whereNumber('id');
    Route::post('/purchase-orders/{id}/receive', [InventoryManagementController::class, 'receivePurchaseOrder'])->whereNumber('id');

    Route::get('/assets', [InventoryManagementController::class, 'assets']);
    Route::post('/assets', [InventoryManagementController::class, 'storeAsset']);
    Route::patch('/assets/{id}', [InventoryManagementController::class, 'updateAsset'])->whereNumber('id');
    Route::post('/assets/{id}/assign', [InventoryManagementController::class, 'assignAsset'])->whereNumber('id');
    Route::post('/assets/{id}/release', [InventoryManagementController::class, 'releaseAsset'])->whereNumber('id');
});
