<?php

use App\Http\Controllers\AcademicController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal', 'permission', 'module.permission:academics'])->group(function (): void {
    Route::get('/academics', [AcademicController::class, 'index'])->name('school-admin.academics.index');
    Route::get('/academics/{screen}', [AcademicController::class, 'show'])->whereIn('screen', [
        'academic-year', 'terms', 'classes', 'sections', 'subjects', 'allocation', 'curriculum', 'calendar', 'promotion',
    ])->name('school-admin.academics.screen');
});
