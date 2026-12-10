<?php

use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('/parent/login', [AccountController::class, 'loginForm'])
    ->defaults('module', 'parent')
    ->name('parent.login');
Route::post('/parent/login', [AccountController::class, 'authenticate'])
    ->defaults('module', 'parent')
    ->middleware('throttle:login')
    ->name('parent.login.store');
Route::get('/parent/register', [AccountController::class, 'registerForm'])
    ->defaults('module', 'parent')
    ->name('parent.register');
Route::post('/parent/register', [AccountController::class, 'register'])
    ->defaults('module', 'parent')
    ->middleware('throttle:5,1')
    ->name('parent.register.store');
