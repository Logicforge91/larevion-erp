<?php

use App\Http\Controllers\TimetableController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal'])->group(function (): void {
    Route::get('/school-admin/timetable', [TimetableController::class, 'index'])->name('school-admin.timetable.index');
    Route::get('/school-admin/timetable/class', [TimetableController::class, 'class'])->name('school-admin.timetable.class');
    Route::get('/school-admin/timetable/teacher', [TimetableController::class, 'teacher'])->name('school-admin.timetable.teacher');
    Route::get('/school-admin/timetable/substitution', [TimetableController::class, 'substitution'])->name('school-admin.timetable.substitution');
});
