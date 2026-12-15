<?php

use App\Http\Controllers\EventsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,super_admin,principal,accountant,hr,teacher', 'subscription.module', 'module.permission:events'])->group(function (): void {
    Route::post('/events/events', [EventsController::class, 'storeEvent'])
        ->middleware('permission')->name('school-admin.events.events.store');
    Route::patch('/events/events/{event}', [EventsController::class, 'updateEvent'])
        ->whereNumber('event')->middleware('permission')->name('school-admin.events.events.update');
    Route::post('/events/events/{event}/publish', [EventsController::class, 'publishEvent'])
        ->whereNumber('event')->middleware('permission')->name('school-admin.events.events.publish');
    Route::post('/events/events/{event}/cancel', [EventsController::class, 'cancelEvent'])
        ->whereNumber('event')->middleware('permission')->name('school-admin.events.events.cancel');
    Route::post('/events/events/{event}/complete', [EventsController::class, 'completeEvent'])
        ->whereNumber('event')->middleware('permission')->name('school-admin.events.events.complete');

    Route::post('/events/participants', [EventsController::class, 'storeParticipant'])
        ->middleware('permission')->name('school-admin.events.participants.store');
    Route::post('/events/events/{event}/participants', [EventsController::class, 'addParticipant'])
        ->whereNumber('event')->middleware('permission')->name('school-admin.events.events.participants.store');
    Route::post('/events/participants/{participant}/status', [EventsController::class, 'updateParticipantStatus'])
        ->whereNumber('participant')->middleware('permission')->name('school-admin.events.participants.status');
    Route::post('/events/participants/{participant}/attendance', [EventsController::class, 'markAttendance'])
        ->whereNumber('participant')->middleware('permission')->name('school-admin.events.participants.attendance');

    Route::post('/events/holidays', [EventsController::class, 'storeHoliday'])
        ->middleware('permission')->name('school-admin.events.holidays.store');
    Route::patch('/events/holidays/{holiday}', [EventsController::class, 'updateHoliday'])
        ->whereNumber('holiday')->middleware('permission')->name('school-admin.events.holidays.update');
    Route::delete('/events/holidays/{holiday}', [EventsController::class, 'destroyHoliday'])
        ->whereNumber('holiday')->middleware('permission')->name('school-admin.events.holidays.destroy');
});
