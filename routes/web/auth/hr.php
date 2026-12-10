<?php

use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('/hr/login', [AccountController::class, 'loginForm'])
    ->defaults('module', 'hr')
    ->name('hr.login');
Route::post('/hr/login', [AccountController::class, 'authenticate'])
    ->defaults('module', 'hr')
    ->middleware('throttle:login')
    ->name('hr.login.store');
Route::get('/hr/register', [AccountController::class, 'registerForm'])
    ->defaults('module', 'hr')
    ->name('hr.register');
Route::post('/hr/register', [AccountController::class, 'register'])
    ->defaults('module', 'hr')
    ->middleware('throttle:5,1')
    ->name('hr.register.store');
