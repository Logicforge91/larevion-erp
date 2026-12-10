<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\UiKitController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/platform-owner', [HomeController::class, 'platformOwner'])->name('platform.owner.home');

Route::get('/ui-kit', [UiKitController::class, 'index'])->name('ui-kit');
Route::redirect('/schools', '/super-admin/schools')
    ->middleware(['auth', 'role:super_admin'])
    ->name('schools.index');
