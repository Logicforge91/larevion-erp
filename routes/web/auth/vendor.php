<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\VendorAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/vendor/login', [AccountController::class, 'loginForm'])
    ->defaults('module', 'vendor')
    ->name('vendor.login');
Route::post('/vendor/login', [AccountController::class, 'authenticate'])
    ->defaults('module', 'vendor')
    ->middleware('throttle:login')
    ->name('vendor.login.store');
Route::get('/vendor/register', [VendorAuthController::class, 'registerForm'])->name('vendor.register');
Route::post('/vendor/register', [VendorAuthController::class, 'register'])->middleware('throttle:10,1')->name('vendor.register.store');
