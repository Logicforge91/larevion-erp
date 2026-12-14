<?php

use App\Http\Controllers\Api\V1\TimetableManagementController;
use Illuminate\Support\Facades\Route;

$registerTimetableRoutes = static function (): void {
    Route::get('/periods', [TimetableManagementController::class, 'periods']);
    Route::post('/periods', [TimetableManagementController::class, 'storePeriod']);
    Route::get('/classrooms', [TimetableManagementController::class, 'classrooms']);
    Route::post('/classrooms', [TimetableManagementController::class, 'storeClassroom']);
    Route::get('/teacher-availability', [TimetableManagementController::class, 'availability']);
    Route::post('/teacher-availability', [TimetableManagementController::class, 'storeAvailability']);
    Route::get('/timetable-templates', [TimetableManagementController::class, 'templates']);
    Route::post('/timetable-templates', [TimetableManagementController::class, 'storeTemplate']);
    Route::get('/timetables', [TimetableManagementController::class, 'timetables']);
    Route::post('/timetables', [TimetableManagementController::class, 'storeTimetable']);
    Route::post('/timetables/generate', [TimetableManagementController::class, 'generate']);
    Route::get('/timetables/classes/{id}', [TimetableManagementController::class, 'classTimetable'])->whereNumber('id');
    Route::get('/timetables/teachers/{id}', [TimetableManagementController::class, 'teacherTimetable'])->whereNumber('id');
    Route::put('/timetables/{id}', [TimetableManagementController::class, 'updateEntries'])->whereNumber('id');
    Route::post('/timetables/{id}/validate', [TimetableManagementController::class, 'validateTimetable'])->whereNumber('id');
    Route::get('/timetables/{id}/versions', [TimetableManagementController::class, 'versions'])->whereNumber('id');
    Route::post('/timetables/{id}/publish', [TimetableManagementController::class, 'publish'])->whereNumber('id');
    Route::post('/teacher-substitutions', [TimetableManagementController::class, 'substitutions']);
};

Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerTimetableRoutes);
