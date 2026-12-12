<?php

use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal', 'permission:students.view', 'module.permission:students', 'subscription.feature:students'])->group(function (): void {
    Route::get('/workspace/modules/students', [StudentController::class, 'index'])->name('school-admin.students.index');
    Route::get('/workspace/modules/guardians', [StudentController::class, 'guardianIndex'])->name('school-admin.guardians.index');
    Route::get('/workspace/modules/students/create', [StudentController::class, 'create'])->name('school-admin.students.create');
    Route::post('/workspace/modules/students', [StudentController::class, 'store'])->middleware('permission:students.create')->name('school-admin.students.store');
    Route::get('/workspace/modules/students/{admissionNumber}', [StudentController::class, 'show'])->name('school-admin.students.show');
});
