<?php

use App\Http\Controllers\Api\V1\TimetableManagementController;
use Illuminate\Support\Facades\Route;

$registerTimetableRoutes = static function (): void {
    Route::get('/periods', [TimetableManagementController::class, 'periods'])->middleware('permission:timetable.view');
    Route::post('/periods', [TimetableManagementController::class, 'storePeriod'])->middleware('permission:timetable.create');
    Route::get('/classrooms', [TimetableManagementController::class, 'classrooms'])->middleware('permission:timetable.view');
    Route::post('/classrooms', [TimetableManagementController::class, 'storeClassroom'])->middleware('permission:timetable.create');
    Route::get('/teacher-availability', [TimetableManagementController::class, 'availability'])->middleware('permission:timetable.view');
    Route::post('/teacher-availability', [TimetableManagementController::class, 'storeAvailability'])->middleware('permission:timetable.update');
    Route::get('/timetable-templates', [TimetableManagementController::class, 'templates'])->middleware('permission:timetable.view');
    Route::post('/timetable-templates', [TimetableManagementController::class, 'storeTemplate'])->middleware('permission:timetable.create');
    Route::get('/timetables', [TimetableManagementController::class, 'timetables'])->middleware('permission:timetable.view');
    Route::post('/timetables', [TimetableManagementController::class, 'storeTimetable'])->middleware('permission:timetable.create');
    Route::post('/timetables/generate', [TimetableManagementController::class, 'generate'])->middleware('permission:timetable.create');
    Route::get('/timetables/classes/{id}', [TimetableManagementController::class, 'classTimetable'])->whereNumber('id')->middleware('permission:timetable.view');
    Route::get('/timetables/teachers/{id}', [TimetableManagementController::class, 'teacherTimetable'])->whereNumber('id')->middleware('permission:timetable.view');
    Route::put('/timetables/{id}', [TimetableManagementController::class, 'updateEntries'])->whereNumber('id')->middleware('permission:timetable.update');
    Route::post('/timetables/{id}/validate', [TimetableManagementController::class, 'validateTimetable'])->whereNumber('id')->middleware('permission:timetable.view');
    Route::get('/timetables/{id}/versions', [TimetableManagementController::class, 'versions'])->whereNumber('id')->middleware('permission:timetable.view');
    Route::post('/timetables/{id}/publish', [TimetableManagementController::class, 'publish'])->whereNumber('id')->middleware('permission:timetable.publish');
    Route::post('/teacher-substitutions', [TimetableManagementController::class, 'substitutions'])->middleware('permission:timetable.update');
};

Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerTimetableRoutes);
Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerTimetableRoutes);
