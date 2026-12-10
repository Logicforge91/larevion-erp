<?php

use App\Http\Controllers\Api\V1\TeacherManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/teachers', [TeacherManagementController::class, 'index'])->middleware('permission:academics.view');
    Route::post('/teachers', [TeacherManagementController::class, 'store'])->middleware('permission:users.invite');
    Route::get('/teachers/{id}', [TeacherManagementController::class, 'show'])->whereNumber('id')->middleware('permission:academics.view');
    Route::patch('/teachers/{id}/profile', [TeacherManagementController::class, 'updateProfile'])->whereNumber('id')->middleware('permission:academics.view');
    Route::post('/teachers/{id}/qualifications', [TeacherManagementController::class, 'storeQualification'])->whereNumber('id')->middleware('permission:academics.view');
    Route::get('/teachers/{teacher}/qualifications/{qualification}/download', [TeacherManagementController::class, 'downloadQualification'])
        ->whereNumber(['teacher', 'qualification'])
        ->middleware('permission:academics.view');
    Route::post('/teachers/{id}/employment-records', [TeacherManagementController::class, 'storeEmploymentRecord'])->whereNumber('id')->middleware('permission:users.invite');
    Route::post('/teacher-assignments', [TeacherManagementController::class, 'storeAssignment'])->middleware('permission:academics.create');
    Route::get('/teacher/classes', [TeacherManagementController::class, 'classes'])->middleware('permission:academics.view');
    Route::get('/lesson-plans', [TeacherManagementController::class, 'lessonPlans'])->middleware('permission:lms.view');
    Route::post('/lesson-plans', [TeacherManagementController::class, 'storeLessonPlan'])->middleware('permission:lms.create');
    Route::patch('/lesson-plans/{id}', [TeacherManagementController::class, 'updateLessonPlan'])->whereNumber('id')->middleware('permission:lms.update');
    Route::get('/study-materials', [TeacherManagementController::class, 'materials'])->middleware('permission:lms.view');
    Route::post('/study-materials', [TeacherManagementController::class, 'storeMaterial'])->middleware('permission:lms.create');
    Route::get('/study-materials/{id}/download', [TeacherManagementController::class, 'downloadMaterial'])->whereNumber('id')->middleware('permission:lms.view');
    Route::get('/parent-meetings', [TeacherManagementController::class, 'meetings']);
    Route::post('/parent-meetings', [TeacherManagementController::class, 'storeMeeting']);
    Route::patch('/parent-meetings/{id}', [TeacherManagementController::class, 'updateMeeting'])->whereNumber('id');
});
