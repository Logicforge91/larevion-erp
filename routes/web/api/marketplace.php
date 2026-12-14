<?php

use App\Http\Controllers\Api\V1\MarketplaceController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/marketplace')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/catalogue', [MarketplaceController::class, 'catalogue']);
    Route::get('/cart', [MarketplaceController::class, 'cart']);
    Route::post('/cart/items', [MarketplaceController::class, 'addToCart']);
    Route::patch('/cart/items/{item}', [MarketplaceController::class, 'updateCartItem'])->whereNumber('item');
    Route::post('/checkout', [MarketplaceController::class, 'checkout']);
    Route::get('/orders', [MarketplaceController::class, 'orders']);
    Route::post('/order-items/{item}/returns', [MarketplaceController::class, 'requestReturn'])->whereNumber('item');
});

Route::prefix('api/v1/marketplace/vendor')->middleware(['auth.token', 'auth', 'role:vendor', 'vendor.access'])->group(function (): void {
    Route::get('/products', [MarketplaceController::class, 'vendorProducts']);
    Route::post('/products', [MarketplaceController::class, 'storeVendorProduct']);
    Route::patch('/products/{product}', [MarketplaceController::class, 'updateVendorProduct'])->whereNumber('product');
    Route::post('/products/{product}/variants', [MarketplaceController::class, 'storeVariant'])->whereNumber('product');
    Route::post('/products/{product}/images', [MarketplaceController::class, 'storeProductImage'])->whereNumber('product');
    Route::post('/categories', [MarketplaceController::class, 'storeCategory']);
    Route::post('/documents', [MarketplaceController::class, 'uploadVendorDocument']);
    Route::get('/orders', [MarketplaceController::class, 'vendorOrders']);
    Route::patch('/orders/{vendorOrder}', [MarketplaceController::class, 'updateVendorOrder'])->whereNumber('vendorOrder');
    Route::post('/returns/{return}/review', [MarketplaceController::class, 'reviewReturn'])->whereNumber('return');
});

Route::prefix('api/v1/marketplace/platform')->middleware(['auth.token', 'auth', 'role:super_admin'])->group(function (): void {
    Route::post('/vendors/{vendor}/settlements', [MarketplaceController::class, 'createSettlement'])->whereNumber('vendor');
});
