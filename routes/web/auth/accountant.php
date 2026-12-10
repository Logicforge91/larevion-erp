<?php

use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('/accountant/login', [AccountController::class, 'loginForm'])
    ->defaults('module', 'accountant')
    ->name('accountant.login');
Route::post('/accountant/login', [AccountController::class, 'authenticate'])
    ->defaults('module', 'accountant')
    ->middleware('throttle:login')
    ->name('accountant.login.store');
Route::get('/accountant/register', [AccountController::class, 'registerForm'])
    ->defaults('module', 'accountant')
    ->name('accountant.register');
Route::post('/accountant/register', [AccountController::class, 'register'])
    ->defaults('module', 'accountant')
    ->middleware('throttle:5,1')
    ->name('accountant.register.store');
