<?php

use App\Http\Controllers\Api\V1\TimetableManagementController;
use Illuminate\Support\Facades\Route;

$registerTimetableRoutes = static function (): void {
    Route::get('/periods', [TimetableManagementController::class, 'periods'])->middleware('permission');
    Route::post('/periods', [TimetableManagementController::class, 'storePeriod'])->middleware('permission');
    Route::get('/classrooms', [TimetableManagementController::class, 'classrooms'])->middleware('permission');
    Route::post('/classrooms', [TimetableManagementController::class, 'storeClassroom'])->middleware('permission');
    Route::get('/teacher-availability', [TimetableManagementController::class, 'availability'])->middleware('permission');
    Route::post('/teacher-availability', [TimetableManagementController::class, 'storeAvailability'])->middleware('permission');
    Route::get('/timetable-templates', [TimetableManagementController::class, 'templates'])->middleware('permission');
    Route::post('/timetable-templates', [TimetableManagementController::class, 'storeTemplate'])->middleware('permission');
    Route::get('/timetables', [TimetableManagementController::class, 'timetables'])->middleware('permission');
    Route::post('/timetables', [TimetableManagementController::class, 'storeTimetable'])->middleware('permission');
    Route::post('/timetables/generate', [TimetableManagementController::class, 'generate'])->middleware(['permission', 'throttle:api-sensitive']);
    Route::get('/timetables/classes/{id}', [TimetableManagementController::class, 'classTimetable'])->middleware('permission')->whereNumber('id');
    Route::get('/timetables/teachers/{id}', [TimetableManagementController::class, 'teacherTimetable'])->middleware('permission')->whereNumber('id');
    Route::put('/timetables/{id}', [TimetableManagementController::class, 'updateEntries'])->middleware('permission')->whereNumber('id');
    Route::post('/timetables/{id}/validate', [TimetableManagementController::class, 'validateTimetable'])->middleware('permission')->whereNumber('id');
    Route::get('/timetables/{id}/versions', [TimetableManagementController::class, 'versions'])->middleware('permission')->whereNumber('id');
    Route::post('/timetables/{id}/publish', [TimetableManagementController::class, 'publish'])->middleware('permission')->whereNumber('id');
    Route::post('/teacher-substitutions', [TimetableManagementController::class, 'substitutions'])->middleware('permission');
};

Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerTimetableRoutes);
