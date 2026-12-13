<?php

use App\Http\Controllers\EventsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,super_admin,principal,accountant,hr,teacher', 'subscription.module', 'module.permission:events'])->group(function (): void {
    Route::post('/workspace/modules/events/events', [EventsController::class, 'storeEvent'])
        ->middleware('permission:events.create')->name('school-admin.events.events.store');
    Route::patch('/workspace/modules/events/events/{event}', [EventsController::class, 'updateEvent'])
        ->whereNumber('event')->middleware('permission:events.update')->name('school-admin.events.events.update');
    Route::post('/workspace/modules/events/events/{event}/publish', [EventsController::class, 'publishEvent'])
        ->whereNumber('event')->middleware('permission:events.update')->name('school-admin.events.events.publish');
    Route::post('/workspace/modules/events/events/{event}/cancel', [EventsController::class, 'cancelEvent'])
        ->whereNumber('event')->middleware('permission:events.update')->name('school-admin.events.events.cancel');
    Route::post('/workspace/modules/events/events/{event}/complete', [EventsController::class, 'completeEvent'])
        ->whereNumber('event')->middleware('permission:events.update')->name('school-admin.events.events.complete');

    Route::post('/workspace/modules/events/participants', [EventsController::class, 'storeParticipant'])
        ->middleware('permission:events.create')->name('school-admin.events.participants.store');
    Route::post('/workspace/modules/events/events/{event}/participants', [EventsController::class, 'addParticipant'])
        ->whereNumber('event')->middleware('permission:events.create')->name('school-admin.events.participants.store');
    Route::post('/workspace/modules/events/participants/{participant}/status', [EventsController::class, 'updateParticipantStatus'])
        ->whereNumber('participant')->middleware('permission:events.update')->name('school-admin.events.participants.status');
    Route::post('/workspace/modules/events/participants/{participant}/attendance', [EventsController::class, 'markAttendance'])
        ->whereNumber('participant')->middleware('permission:events.update')->name('school-admin.events.participants.attendance');

    Route::post('/workspace/modules/events/holidays', [EventsController::class, 'storeHoliday'])
        ->middleware('permission:events.create')->name('school-admin.events.holidays.store');
    Route::patch('/workspace/modules/events/holidays/{holiday}', [EventsController::class, 'updateHoliday'])
        ->whereNumber('holiday')->middleware('permission:events.update')->name('school-admin.events.holidays.update');
    Route::delete('/workspace/modules/events/holidays/{holiday}', [EventsController::class, 'destroyHoliday'])
        ->whereNumber('holiday')->middleware('permission:events.delete')->name('school-admin.events.holidays.destroy');
});
