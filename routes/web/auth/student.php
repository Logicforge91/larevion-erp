<?php

use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('/student/login', [AccountController::class, 'loginForm'])
    ->defaults('module', 'student')
    ->name('student.login');
Route::post('/student/login', [AccountController::class, 'authenticate'])
    ->defaults('module', 'student')
    ->middleware('throttle:login')
    ->name('student.login.store');
Route::get('/student/register', [AccountController::class, 'registerForm'])
    ->defaults('module', 'student')
    ->name('student.register');
Route::post('/student/register', [AccountController::class, 'register'])
    ->defaults('module', 'student')
    ->middleware('throttle:5,1')
    ->name('student.register.store');
