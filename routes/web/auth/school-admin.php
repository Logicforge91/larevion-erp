<?php

use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('/school-admin/login', [AccountController::class, 'loginForm'])
    ->defaults('module', 'school_admin')
    ->name('school-admin.login');
Route::post('/school-admin/login', [AccountController::class, 'authenticate'])
    ->defaults('module', 'school_admin')
    ->middleware('throttle:login')
    ->name('school-admin.login.store');
Route::get('/school-admin/register', [AccountController::class, 'registerForm'])
    ->defaults('module', 'school_admin')
    ->name('school-admin.register');
Route::post('/school-admin/register', [AccountController::class, 'register'])
    ->defaults('module', 'school_admin')
    ->middleware('throttle:5,1')
    ->name('school-admin.register.store');
