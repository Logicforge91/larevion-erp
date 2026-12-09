<?php

use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\PublicSchoolController;
use Illuminate\Support\Facades\Route;

Route::get('/marketplace', [MarketplaceController::class, 'index'])->name('marketplace.home');
Route::get('/marketplace/{screen}', [MarketplaceController::class, 'show'])
    ->whereIn('screen', MarketplaceController::screens())
    ->name('marketplace.screen');
Route::post('/marketplace/cart', [MarketplaceController::class, 'addToCart'])->name('marketplace.cart.store');
Route::post('/marketplace/checkout', [MarketplaceController::class, 'checkout'])->middleware('auth')->name('marketplace.checkout.store');
Route::get('/school-site/{slug?}', [PublicSchoolController::class, 'index'])
    ->where('slug', '[a-z0-9-]+')
    ->name('school.public');
