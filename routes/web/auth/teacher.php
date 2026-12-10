<?php

use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('/teacher/login', [AccountController::class, 'loginForm'])
    ->defaults('module', 'teacher')
    ->name('teacher.login');
Route::post('/teacher/login', [AccountController::class, 'authenticate'])
    ->defaults('module', 'teacher')
    ->middleware('throttle:login')
    ->name('teacher.login.store');
Route::get('/teacher/register', [AccountController::class, 'registerForm'])
    ->defaults('module', 'teacher')
    ->name('teacher.register');
Route::post('/teacher/register', [AccountController::class, 'register'])
    ->defaults('module', 'teacher')
    ->middleware('throttle:5,1')
    ->name('teacher.register.store');
