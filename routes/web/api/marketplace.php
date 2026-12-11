<?php

use App\Http\Controllers\Api\V1\MarketplaceController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/marketplace')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/catalogue', [MarketplaceController::class, 'catalogue'])->middleware('permission:marketplace.view');
    Route::get('/cart', [MarketplaceController::class, 'cart'])->middleware('permission:marketplace.view');
    Route::post('/cart/items', [MarketplaceController::class, 'addToCart'])->middleware('permission:marketplace.purchase');
    Route::patch('/cart/items/{item}', [MarketplaceController::class, 'updateCartItem'])->whereNumber('item')->middleware('permission:marketplace.purchase');
    Route::post('/checkout', [MarketplaceController::class, 'checkout'])->middleware('permission:marketplace.purchase');
    Route::get('/orders', [MarketplaceController::class, 'orders'])->middleware('permission:marketplace.orders.view');
    Route::post('/order-items/{item}/returns', [MarketplaceController::class, 'requestReturn'])->whereNumber('item')->middleware('permission:marketplace.returns.create');
});

Route::prefix('api/v1/marketplace/vendor')->middleware(['auth.token', 'auth', 'role:vendor', 'vendor.access'])->group(function (): void {
    Route::get('/products', [MarketplaceController::class, 'vendorProducts'])->middleware('permission:marketplace.products.view');
    Route::post('/products', [MarketplaceController::class, 'storeVendorProduct'])->middleware('permission:marketplace.products.create');
    Route::patch('/products/{product}', [MarketplaceController::class, 'updateVendorProduct'])->whereNumber('product')->middleware('permission:marketplace.products.update');
    Route::post('/products/{product}/variants', [MarketplaceController::class, 'storeVariant'])->whereNumber('product')->middleware('permission:marketplace.products.update');
    Route::post('/products/{product}/images', [MarketplaceController::class, 'storeProductImage'])->whereNumber('product')->middleware('permission:marketplace.products.update');
    Route::post('/categories', [MarketplaceController::class, 'storeCategory'])->middleware('permission:marketplace.products.create');
    Route::post('/documents', [MarketplaceController::class, 'uploadVendorDocument'])->middleware('permission:marketplace.vendor.manage');
    Route::get('/orders', [MarketplaceController::class, 'vendorOrders'])->middleware('permission:marketplace.orders.view');
    Route::patch('/orders/{vendorOrder}', [MarketplaceController::class, 'updateVendorOrder'])->whereNumber('vendorOrder')->middleware('permission:marketplace.orders.update');
    Route::post('/returns/{return}/review', [MarketplaceController::class, 'reviewReturn'])->whereNumber('return')->middleware('permission:marketplace.returns.update');
});

Route::prefix('api/v1/marketplace/platform')->middleware(['auth.token', 'auth', 'role:super_admin'])->group(function (): void {
    Route::post('/vendors/{vendor}/settlements', [MarketplaceController::class, 'createSettlement'])->whereNumber('vendor')->middleware('permission:marketplace.settlements.manage');
});
