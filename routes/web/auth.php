<?php

use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Route;

/*
 * Unified authentication boundary: one login entry point for every role.
 * The `module` query value is only a preselection hint — after sign-in,
 * the user's role determines the available workspace. The deprecated
 * per-role URLs were removed in Phase 4 (flag-gated compatibility
 * redirects live in legacy.php, see config/legacy.php).
 */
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
Route::post('/logout', [AccountController::class, 'logout'])->middleware('auth')->name('account.logout');
Route::post('/tenant/switch', [AccountController::class, 'switchTenant'])->middleware('auth')->name('dashboard.tenant.switch');
Route::patch('/account/profile', [AccountController::class, 'updateProfile'])->middleware('auth')->name('account.profile.update');

require __DIR__.'/auth/legacy.php';
