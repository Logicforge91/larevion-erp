<?php

use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal', 'permission', 'module.permission:students', 'subscription.feature:students'])->group(function (): void {
    Route::get('/students', [StudentController::class, 'index'])->name('school-admin.students.index');
    Route::get('/guardians', [StudentController::class, 'guardianIndex'])->name('school-admin.guardians.index');
    Route::get('/students/create', [StudentController::class, 'create'])->name('school-admin.students.create');
    Route::post('/students', [StudentController::class, 'store'])->middleware('permission')->name('school-admin.students.store');
    Route::get('/students/{admissionNumber}', [StudentController::class, 'show'])->name('school-admin.students.show');
});
