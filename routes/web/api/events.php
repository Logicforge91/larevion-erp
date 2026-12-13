<?php

use App\Http\Controllers\Api\V1\EventsManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/events')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [EventsManagementController::class, 'dashboard'])->middleware('permission:events.view');

    Route::get('/events', [EventsManagementController::class, 'events'])->middleware('permission:events.view');
    Route::get('/events/{id}', [EventsManagementController::class, 'showEvent'])->whereNumber('id')->middleware('permission:events.view');
    Route::post('/events', [EventsManagementController::class, 'storeEvent'])->middleware('permission:events.create');
    Route::patch('/events/{id}', [EventsManagementController::class, 'updateEvent'])->whereNumber('id')->middleware('permission:events.update');
    Route::post('/events/{id}/publish', [EventsManagementController::class, 'publishEvent'])->whereNumber('id')->middleware('permission:events.update');
    Route::post('/events/{id}/cancel', [EventsManagementController::class, 'cancelEvent'])->whereNumber('id')->middleware('permission:events.update');
    Route::post('/events/{id}/complete', [EventsManagementController::class, 'completeEvent'])->whereNumber('id')->middleware('permission:events.update');

    Route::get('/participants', [EventsManagementController::class, 'participants'])->middleware('permission:events.view');
    Route::post('/events/{id}/participants', [EventsManagementController::class, 'addParticipant'])->whereNumber('id')->middleware('permission:events.create');
    Route::post('/participants/{id}/status', [EventsManagementController::class, 'updateParticipantStatus'])->whereNumber('id')->middleware('permission:events.update');
    Route::post('/participants/{id}/attendance', [EventsManagementController::class, 'markAttendance'])->whereNumber('id')->middleware('permission:events.update');

    Route::get('/holidays', [EventsManagementController::class, 'holidays'])->middleware('permission:events.view');
    Route::post('/holidays', [EventsManagementController::class, 'storeHoliday'])->middleware('permission:events.create');
    Route::patch('/holidays/{id}', [EventsManagementController::class, 'updateHoliday'])->whereNumber('id')->middleware('permission:events.update');
    Route::delete('/holidays/{id}', [EventsManagementController::class, 'destroyHoliday'])->whereNumber('id')->middleware('permission:events.delete');
});
