<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:parent', 'permission:students.view'])->group(function (): void {
    Route::get('/parent', [PortalController::class, 'parent'])->name('parent.portal');
    Route::post('/parent/applications', [PortalController::class, 'storeParentApplication'])
        ->middleware('permission:admissions.apply')
        ->name('parent.applications.store');
    Route::get('/parent/{screen}', [PortalController::class, 'parentScreen'])
        ->whereIn('screen', PortalController::parentScreens())
        ->name('parent.screen');
});
