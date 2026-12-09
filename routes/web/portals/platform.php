<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:super_admin'])->group(function (): void {
    // The authenticated platform workspace remains available at /dashboard for compatibility.
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/platform', [DashboardController::class, 'index'])->name('platform.home');
});
