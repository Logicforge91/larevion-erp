<?php

use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\PublicSchoolController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'permission:marketplace.view'])->group(function (): void {
    Route::get('/marketplace', [MarketplaceController::class, 'index'])->name('marketplace.home');
    Route::get('/marketplace/{screen}', [MarketplaceController::class, 'show'])
        ->whereIn('screen', MarketplaceController::screens())
        ->name('marketplace.screen');
    Route::post('/marketplace/cart', [MarketplaceController::class, 'addToCart'])
        ->middleware('permission:marketplace.purchase')
        ->name('marketplace.cart.store');
    Route::post('/marketplace/checkout', [MarketplaceController::class, 'checkout'])
        ->middleware('permission:marketplace.purchase')
        ->name('marketplace.checkout.store');
});
Route::get('/school-site/enquire', [PublicSchoolController::class, 'enquiry'])->name('school.public.enquiry');
Route::post('/school-site/enquire', [PublicSchoolController::class, 'storeEnquiry'])
    ->middleware('throttle:public-enquiries')
    ->name('school.public.enquiry.store');
Route::get('/school-site/{slug}/enquire', [PublicSchoolController::class, 'enquiry'])
    ->where('slug', '[a-z0-9-]+')
    ->name('school.public.enquiry.slug');
Route::post('/school-site/{slug}/enquire', [PublicSchoolController::class, 'storeEnquiry'])
    ->where('slug', '[a-z0-9-]+')
    ->middleware('throttle:public-enquiries')
    ->name('school.public.enquiry.slug.store');
Route::get('/school-site/{slug?}', [PublicSchoolController::class, 'index'])
    ->where('slug', '[a-z0-9-]+')
    ->name('school.public');
