<?php

use App\Http\Controllers\TimetableController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal', 'permission:timetable.view', 'module.permission:timetable'])->group(function (): void {
    Route::get('/workspace/modules/timetable', [TimetableController::class, 'index'])->name('school-admin.timetable.index');
    Route::get('/workspace/modules/timetable/class', [TimetableController::class, 'class'])->name('school-admin.timetable.class');
    Route::get('/workspace/modules/timetable/teacher', [TimetableController::class, 'teacher'])->name('school-admin.timetable.teacher');
    Route::get('/workspace/modules/timetable/substitution', [TimetableController::class, 'substitution'])->name('school-admin.timetable.substitution');
});
