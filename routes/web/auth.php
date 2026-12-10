<?php

use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AccountController::class, 'loginForm'])->name('login');
Route::post('/login', [AccountController::class, 'authenticate'])->middleware('throttle:login')->name('login.store');
Route::get('/register', [AccountController::class, 'registerForm'])->name('register');
Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
Route::get('/forgot-password', [AccountController::class, 'forgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [AccountController::class, 'sendPasswordResetLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [AccountController::class, 'resetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [AccountController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
Route::get('/login/challenge', [AccountController::class, 'challenge'])->name('auth.challenge');
Route::post('/login/challenge/otp', [AccountController::class, 'verifyOtp'])->middleware('throttle:5,1')->name('auth.challenge.otp');
Route::post('/login/challenge/recovery', [AccountController::class, 'verifyRecoveryCode'])->middleware('throttle:5,1')->name('auth.challenge.recovery');
$webAuthModules = array_keys(config('portals.modules', []));
Route::get('/login/{module}', [AccountController::class, 'loginForm'])
    ->whereIn('module', $webAuthModules)
    ->name('module.login');
Route::post('/login/{module}', [AccountController::class, 'authenticate'])
    ->whereIn('module', $webAuthModules)
    ->middleware('throttle:login')
    ->name('module.login.store');
Route::get('/register/{module}', [AccountController::class, 'registerForm'])
    ->whereIn('module', config('portals.invitation_roles', []))
    ->name('module.register');
Route::post('/register/{module}', [AccountController::class, 'register'])
    ->whereIn('module', config('portals.invitation_roles', []))
    ->middleware('throttle:5,1')
    ->name('module.register.store');
Route::post('/logout', [AccountController::class, 'logout'])->middleware('auth')->name('account.logout');

require __DIR__.'/auth/vendor.php';
require __DIR__.'/auth/super-admin.php';
require __DIR__.'/auth/school-admin.php';
require __DIR__.'/auth/principal.php';
require __DIR__.'/auth/teacher.php';
require __DIR__.'/auth/student.php';
require __DIR__.'/auth/parent.php';
require __DIR__.'/auth/accountant.php';
require __DIR__.'/auth/hr.php';
