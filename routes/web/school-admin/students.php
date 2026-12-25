<?php

use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal', 'permission', 'module.permission:students', 'subscription.feature:students'])->group(function (): void {
    Route::get('/students', [StudentController::class, 'index'])->name('school-admin.students.index');
    Route::get('/guardians', [StudentController::class, 'guardianIndex'])->name('school-admin.guardians.index');
    Route::get('/students/create', [StudentController::class, 'create'])->name('school-admin.students.create');
    Route::post('/students', [StudentController::class, 'store'])->middleware('permission')->name('school-admin.students.store');
    Route::post('/students/{admissionNumber}/guardians', [StudentController::class, 'storeGuardian'])->name('school-admin.students.guardians.store');
    Route::patch('/students/{admissionNumber}/guardians/{guardian}', [StudentController::class, 'updateGuardian'])->whereNumber('guardian')->name('school-admin.students.guardians.update');
    Route::get('/students/{admissionNumber}/report-card/download', [StudentController::class, 'downloadReportCard'])->name('school-admin.students.report-card.download');
    Route::get('/students/{admissionNumber}/results/{result}', [StudentController::class, 'showResult'])->whereNumber('result')->name('school-admin.students.results.show');
    Route::get('/students/{admissionNumber}/documents/{document}/preview', [StudentController::class, 'previewDocument'])->whereNumber('document')->name('school-admin.students.documents.preview');
    Route::get('/students/{admissionNumber}/activity/export', [StudentController::class, 'exportActivity'])->name('school-admin.students.activity.export');
    Route::get('/students/{admissionNumber}/timetable', [StudentController::class, 'timetable'])->name('school-admin.students.timetable');
    Route::get('/students/{admissionNumber}', [StudentController::class, 'show'])->name('school-admin.students.show');
});
