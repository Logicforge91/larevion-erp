<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:student'])->group(function (): void {
    Route::get('/student-portal', [PortalController::class, 'student'])->name('student.portal');
    Route::get('/student-portal/lessons/{lesson}/media', [PortalController::class, 'downloadLessonMedia'])->whereNumber('lesson')->name('student.lesson-media');
    Route::get('/student-portal/{screen}', [PortalController::class, 'studentScreen'])
        ->whereIn('screen', PortalController::studentScreens())
        ->name('student.screen');
});
