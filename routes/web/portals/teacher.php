<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:teacher'])->group(function (): void {
    Route::get('/teacher-portal', [PortalController::class, 'teacher'])->name('teacher.portal');
    Route::get('/teacher-portal/{screen}', [PortalController::class, 'teacherScreen'])
        ->whereIn('screen', PortalController::teacherScreens())
        ->name('teacher.screen');
});
