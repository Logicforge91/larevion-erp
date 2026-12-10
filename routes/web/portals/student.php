<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:student', 'permission:students.view'])->group(function (): void {
    Route::get('/student', [PortalController::class, 'student'])->name('student.portal');
    Route::get('/student/lessons/{lesson}/media', [PortalController::class, 'downloadLessonMedia'])->whereNumber('lesson')->name('student.lesson-media');
    Route::get('/student/{screen}', [PortalController::class, 'studentScreen'])
        ->whereIn('screen', PortalController::studentScreens())
        ->name('student.screen');
});
