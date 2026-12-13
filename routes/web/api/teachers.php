<?php

use App\Http\Controllers\Api\V1\TeacherManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/teachers', [TeacherManagementController::class, 'index'])->middleware('permission');
    Route::post('/teachers', [TeacherManagementController::class, 'store'])->middleware('permission');
    Route::get('/teachers/{id}', [TeacherManagementController::class, 'show'])->whereNumber('id')->middleware('permission');
    Route::patch('/teachers/{id}/profile', [TeacherManagementController::class, 'updateProfile'])->whereNumber('id')->middleware('permission');
    Route::post('/teachers/{id}/qualifications', [TeacherManagementController::class, 'storeQualification'])->whereNumber('id')->middleware('permission');
    Route::get('/teachers/{teacher}/qualifications/{qualification}/download', [TeacherManagementController::class, 'downloadQualification'])
        ->whereNumber(['teacher', 'qualification'])
        ->middleware('permission');
    Route::post('/teachers/{id}/employment-records', [TeacherManagementController::class, 'storeEmploymentRecord'])->whereNumber('id')->middleware('permission');
    Route::post('/teacher-assignments', [TeacherManagementController::class, 'storeAssignment'])->middleware('permission');
    Route::get('/teacher/classes', [TeacherManagementController::class, 'classes'])->middleware('permission');
    Route::get('/lesson-plans', [TeacherManagementController::class, 'lessonPlans'])->middleware('permission');
    Route::post('/lesson-plans', [TeacherManagementController::class, 'storeLessonPlan'])->middleware('permission');
    Route::patch('/lesson-plans/{id}', [TeacherManagementController::class, 'updateLessonPlan'])->whereNumber('id')->middleware('permission');
    Route::get('/study-materials', [TeacherManagementController::class, 'materials'])->middleware('permission');
    Route::post('/study-materials', [TeacherManagementController::class, 'storeMaterial'])->middleware('permission');
    Route::get('/study-materials/{id}/download', [TeacherManagementController::class, 'downloadMaterial'])->whereNumber('id')->middleware('permission');
    Route::get('/parent-meetings', [TeacherManagementController::class, 'meetings']);
    Route::post('/parent-meetings', [TeacherManagementController::class, 'storeMeeting']);
    Route::patch('/parent-meetings/{id}', [TeacherManagementController::class, 'updateMeeting'])->whereNumber('id');
});
