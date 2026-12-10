<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:teacher', 'permission:students.view'])->group(function (): void {
    Route::get('/teacher', [PortalController::class, 'teacher'])->name('teacher.portal');
    Route::get('/teacher/{screen}', [PortalController::class, 'teacherScreen'])
        ->whereIn('screen', PortalController::teacherScreens())
        ->name('teacher.screen');
});
