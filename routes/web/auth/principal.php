<?php

use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('/principal/login', [AccountController::class, 'loginForm'])
    ->defaults('module', 'principal')
    ->name('principal.login');
Route::post('/principal/login', [AccountController::class, 'authenticate'])
    ->defaults('module', 'principal')
    ->middleware('throttle:login')
    ->name('principal.login.store');
Route::get('/principal/register', [AccountController::class, 'registerForm'])
    ->defaults('module', 'principal')
    ->name('principal.register');
Route::post('/principal/register', [AccountController::class, 'register'])
    ->defaults('module', 'principal')
    ->middleware('throttle:5,1')
    ->name('principal.register.store');
