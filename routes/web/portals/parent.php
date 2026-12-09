<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:parent'])->group(function (): void {
    Route::get('/parent-portal', [PortalController::class, 'parent'])->name('parent.portal');
    Route::get('/parent-portal/{screen}', [PortalController::class, 'parentScreen'])
        ->whereIn('screen', PortalController::parentScreens())
        ->name('parent.screen');
});
