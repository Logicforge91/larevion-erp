<?php

use App\Http\Controllers\Api\V1\TeacherManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/teachers', [TeacherManagementController::class, 'index']);
    Route::post('/teachers', [TeacherManagementController::class, 'store']);
    Route::get('/teachers/{id}', [TeacherManagementController::class, 'show'])->whereNumber('id');
    Route::patch('/teachers/{id}/profile', [TeacherManagementController::class, 'updateProfile'])->whereNumber('id');
    Route::post('/teachers/{id}/qualifications', [TeacherManagementController::class, 'storeQualification'])->whereNumber('id');
    Route::get('/teachers/{teacher}/qualifications/{qualification}/download', [TeacherManagementController::class, 'downloadQualification'])
        ->whereNumber(['teacher', 'qualification'])
        ;
    Route::post('/teachers/{id}/employment-records', [TeacherManagementController::class, 'storeEmploymentRecord'])->whereNumber('id');
    Route::post('/teacher-assignments', [TeacherManagementController::class, 'storeAssignment']);
    Route::get('/teacher/classes', [TeacherManagementController::class, 'classes']);
    Route::get('/lesson-plans', [TeacherManagementController::class, 'lessonPlans']);
    Route::post('/lesson-plans', [TeacherManagementController::class, 'storeLessonPlan']);
    Route::patch('/lesson-plans/{id}', [TeacherManagementController::class, 'updateLessonPlan'])->whereNumber('id');
    Route::get('/study-materials', [TeacherManagementController::class, 'materials']);
    Route::post('/study-materials', [TeacherManagementController::class, 'storeMaterial']);
    Route::get('/study-materials/{id}/download', [TeacherManagementController::class, 'downloadMaterial'])->whereNumber('id');
    Route::get('/parent-meetings', [TeacherManagementController::class, 'meetings']);
    Route::post('/parent-meetings', [TeacherManagementController::class, 'storeMeeting']);
    Route::patch('/parent-meetings/{id}', [TeacherManagementController::class, 'updateMeeting'])->whereNumber('id');
});
