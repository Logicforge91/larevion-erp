<?php

use App\Http\Controllers\Api\V1\MarketplaceController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/marketplace')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/catalogue', [MarketplaceController::class, 'catalogue'])->middleware('permission');
    Route::get('/cart', [MarketplaceController::class, 'cart'])->middleware('permission');
    Route::post('/cart/items', [MarketplaceController::class, 'addToCart'])->middleware('permission');
    Route::patch('/cart/items/{item}', [MarketplaceController::class, 'updateCartItem'])->whereNumber('item')->middleware('permission');
    Route::post('/checkout', [MarketplaceController::class, 'checkout'])->middleware('permission');
    Route::get('/orders', [MarketplaceController::class, 'orders'])->middleware('permission');
    Route::post('/order-items/{item}/returns', [MarketplaceController::class, 'requestReturn'])->whereNumber('item')->middleware('permission');
});

Route::prefix('api/v1/marketplace/vendor')->middleware(['auth.token', 'auth', 'role:vendor', 'vendor.access'])->group(function (): void {
    Route::get('/products', [MarketplaceController::class, 'vendorProducts'])->middleware('permission');
    Route::post('/products', [MarketplaceController::class, 'storeVendorProduct'])->middleware('permission');
    Route::patch('/products/{product}', [MarketplaceController::class, 'updateVendorProduct'])->whereNumber('product')->middleware('permission');
    Route::post('/products/{product}/variants', [MarketplaceController::class, 'storeVariant'])->whereNumber('product')->middleware('permission');
    Route::post('/products/{product}/images', [MarketplaceController::class, 'storeProductImage'])->whereNumber('product')->middleware('permission');
    Route::post('/categories', [MarketplaceController::class, 'storeCategory'])->middleware('permission');
    Route::post('/documents', [MarketplaceController::class, 'uploadVendorDocument'])->middleware('permission');
    Route::get('/orders', [MarketplaceController::class, 'vendorOrders'])->middleware('permission');
    Route::patch('/orders/{vendorOrder}', [MarketplaceController::class, 'updateVendorOrder'])->whereNumber('vendorOrder')->middleware('permission');
    Route::post('/returns/{return}/review', [MarketplaceController::class, 'reviewReturn'])->whereNumber('return')->middleware('permission');
});

Route::prefix('api/v1/marketplace/platform')->middleware(['auth.token', 'auth', 'role:super_admin'])->group(function (): void {
    Route::post('/vendors/{vendor}/settlements', [MarketplaceController::class, 'createSettlement'])->whereNumber('vendor')->middleware('permission');
});
