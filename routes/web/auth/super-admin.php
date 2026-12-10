<?php

use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('/super-admin/login', [AccountController::class, 'loginForm'])
    ->defaults('module', 'platform')
    ->name('super-admin.login');
Route::post('/super-admin/login', [AccountController::class, 'authenticate'])
    ->defaults('module', 'platform')
    ->middleware('throttle:login')
    ->name('super-admin.login.store');
Route::get('/super-admin/register', [AccountController::class, 'registerForm'])
    ->defaults('module', 'platform')
    ->name('super-admin.register');
Route::post('/super-admin/register', [AccountController::class, 'register'])
    ->defaults('module', 'platform')
    ->middleware('throttle:5,1')
    ->name('super-admin.register.store');
