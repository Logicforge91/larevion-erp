<?php

use App\Http\Controllers\Api\V1\EventsManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/events')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member', 'permission'])->group(function (): void {
    Route::get('/dashboard', [EventsManagementController::class, 'dashboard']);

    Route::get('/events', [EventsManagementController::class, 'events']);
    Route::get('/events/{id}', [EventsManagementController::class, 'showEvent'])->whereNumber('id');
    Route::post('/events', [EventsManagementController::class, 'storeEvent']);
    Route::patch('/events/{id}', [EventsManagementController::class, 'updateEvent'])->whereNumber('id');
    Route::post('/events/{id}/publish', [EventsManagementController::class, 'publishEvent'])->whereNumber('id');
    Route::post('/events/{id}/cancel', [EventsManagementController::class, 'cancelEvent'])->whereNumber('id');
    Route::post('/events/{id}/complete', [EventsManagementController::class, 'completeEvent'])->whereNumber('id');

    Route::get('/participants', [EventsManagementController::class, 'participants']);
    Route::post('/events/{id}/participants', [EventsManagementController::class, 'addParticipant'])->whereNumber('id');
    Route::post('/participants/{id}/status', [EventsManagementController::class, 'updateParticipantStatus'])->whereNumber('id');
    Route::post('/participants/{id}/attendance', [EventsManagementController::class, 'markAttendance'])->whereNumber('id');

    Route::get('/holidays', [EventsManagementController::class, 'holidays']);
    Route::post('/holidays', [EventsManagementController::class, 'storeHoliday']);
    Route::patch('/holidays/{id}', [EventsManagementController::class, 'updateHoliday'])->whereNumber('id');
    Route::delete('/holidays/{id}', [EventsManagementController::class, 'destroyHoliday'])->whereNumber('id');
});
