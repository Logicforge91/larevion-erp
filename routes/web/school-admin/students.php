<?php

use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal'])->group(function (): void {
    Route::get('/school-admin/students', [StudentController::class, 'index'])->name('school-admin.students.index');
    Route::get('/school-admin/students/create', [StudentController::class, 'create'])->name('school-admin.students.create');
    Route::post('/school-admin/students', [StudentController::class, 'store'])->name('school-admin.students.store');
    Route::get('/school-admin/students/{admissionNumber}', [StudentController::class, 'show'])->name('school-admin.students.show');
});
