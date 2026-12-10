<?php

use App\Http\Controllers\ExaminationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal'])->group(function (): void {
    Route::get('/school-admin/examinations', [ExaminationController::class, 'index'])->name('school-admin.examinations.index');
    Route::get('/school-admin/examinations/{screen}', [ExaminationController::class, 'show'])->whereIn('screen', [
        'dashboard', 'create', 'timetable', 'marks', 'grades', 'verification', 'publishing', 'report-card', 'performance',
    ])->name('school-admin.examinations.screen');
});
