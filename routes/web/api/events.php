<?php

use App\Http\Controllers\Api\V1\EventsManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/events')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [EventsManagementController::class, 'dashboard'])->middleware('permission');

    Route::get('/events', [EventsManagementController::class, 'events'])->middleware('permission');
    Route::get('/events/{id}', [EventsManagementController::class, 'showEvent'])->whereNumber('id')->middleware('permission');
    Route::post('/events', [EventsManagementController::class, 'storeEvent'])->middleware('permission');
    Route::patch('/events/{id}', [EventsManagementController::class, 'updateEvent'])->whereNumber('id')->middleware('permission');
    Route::post('/events/{id}/publish', [EventsManagementController::class, 'publishEvent'])->whereNumber('id')->middleware('permission');
    Route::post('/events/{id}/cancel', [EventsManagementController::class, 'cancelEvent'])->whereNumber('id')->middleware('permission');
    Route::post('/events/{id}/complete', [EventsManagementController::class, 'completeEvent'])->whereNumber('id')->middleware('permission');

    Route::get('/participants', [EventsManagementController::class, 'participants'])->middleware('permission');
    Route::post('/events/{id}/participants', [EventsManagementController::class, 'addParticipant'])->whereNumber('id')->middleware('permission');
    Route::post('/participants/{id}/status', [EventsManagementController::class, 'updateParticipantStatus'])->whereNumber('id')->middleware('permission');
    Route::post('/participants/{id}/attendance', [EventsManagementController::class, 'markAttendance'])->whereNumber('id')->middleware('permission');

    Route::get('/holidays', [EventsManagementController::class, 'holidays'])->middleware('permission');
    Route::post('/holidays', [EventsManagementController::class, 'storeHoliday'])->middleware('permission');
    Route::patch('/holidays/{id}', [EventsManagementController::class, 'updateHoliday'])->whereNumber('id')->middleware('permission');
    Route::delete('/holidays/{id}', [EventsManagementController::class, 'destroyHoliday'])->whereNumber('id')->middleware('permission');
});
