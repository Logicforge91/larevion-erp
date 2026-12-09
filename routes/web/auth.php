<?php

use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AccountController::class, 'loginForm'])->name('login');
Route::post('/login', [AccountController::class, 'authenticate'])->middleware('throttle:5,1')->name('login.store');
Route::get('/register', [AccountController::class, 'registerForm'])->name('register');
Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
$webAuthModules = array_keys(config('portals.modules', []));
Route::get('/login/{module}', [AccountController::class, 'loginForm'])
    ->whereIn('module', $webAuthModules)
    ->name('module.login');
Route::post('/login/{module}', [AccountController::class, 'authenticate'])
    ->whereIn('module', $webAuthModules)
    ->middleware('throttle:5,1')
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
