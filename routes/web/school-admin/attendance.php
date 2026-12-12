<?php

use App\Http\Controllers\AttendanceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal,hr', 'permission:attendance.view', 'module.permission:attendance', 'subscription.feature:attendance'])->group(function (): void {
    Route::get('/workspace/modules/attendance', [AttendanceController::class, 'index'])->name('school-admin.attendance.index');
    Route::get('/workspace/modules/attendance/student', [AttendanceController::class, 'student'])->name('school-admin.attendance.student');
    Route::get('/workspace/modules/attendance/{screen}', [AttendanceController::class, 'show'])->whereIn('screen', [
        'daily', 'monthly', 'staff', 'corrections', 'leave-approvals', 'reports', 'notification-history',
    ])->name('school-admin.attendance.screen');
});
