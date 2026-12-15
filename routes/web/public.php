<?php

use App\Http\Controllers\CertificateVerificationController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/pricing', [HomeController::class, 'pricing'])->name('website.pricing');
Route::get('/privacy', [HomeController::class, 'page'])->defaults('key', 'privacy')->name('website.privacy');
Route::get('/terms', [HomeController::class, 'page'])->defaults('key', 'terms')->name('website.terms');
Route::get('/accessibility', [HomeController::class, 'page'])->defaults('key', 'accessibility')->name('website.accessibility');
Route::get('/status', [HomeController::class, 'status'])->name('website.status');
Route::get('/certificates/verify/{code}', [CertificateVerificationController::class, 'show'])->name('certificate.verify');
Route::get('/contact', [HomeController::class, 'contact'])->name('website.contact');
Route::get('/book-demo', [HomeController::class, 'demo'])->name('website.demo');
Route::post('/contact', [HomeController::class, 'submitEnquiry'])->middleware('throttle:5,1')->name('website.contact.store');
Route::post('/book-demo', [HomeController::class, 'submitEnquiry'])->middleware('throttle:5,1')->name('website.demo.store');
Route::get('/features', [HomeController::class, 'page'])->defaults('key', 'features')->name('website.features');
Route::get('/solutions', [HomeController::class, 'page'])->defaults('key', 'solutions')->name('website.solutions');
Route::get('/about', [HomeController::class, 'page'])->defaults('key', 'about')->name('website.about');
Route::get('/help-center', [HomeController::class, 'page'])->defaults('key', 'help-center')->name('website.help-center');
Route::get('/platform-owner', [HomeController::class, 'platformOwner'])->name('platform.owner.home');
