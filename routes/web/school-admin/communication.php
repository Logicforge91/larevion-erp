<?php

use App\Http\Controllers\CommunicationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,super_admin,principal,accountant,hr,teacher', 'subscription.module', 'module.permission:communication'])->group(function (): void {
    Route::post('/workspace/modules/communication/announcements', [CommunicationController::class, 'storeAnnouncement'])
        ->middleware('permission:communication.create')->name('school-admin.communication.announcements.store');
    Route::patch('/workspace/modules/communication/announcements/{announcement}', [CommunicationController::class, 'updateAnnouncement'])
        ->whereNumber('announcement')->middleware('permission:communication.update')->name('school-admin.communication.announcements.update');
    Route::post('/workspace/modules/communication/announcements/{announcement}/publish', [CommunicationController::class, 'publishAnnouncement'])
        ->whereNumber('announcement')->middleware('permission:communication.update')->name('school-admin.communication.announcements.publish');
    Route::post('/workspace/modules/communication/announcements/{announcement}/archive', [CommunicationController::class, 'archiveAnnouncement'])
        ->whereNumber('announcement')->middleware('permission:communication.update')->name('school-admin.communication.announcements.archive');

    Route::post('/workspace/modules/communication/templates', [CommunicationController::class, 'storeTemplate'])
        ->middleware('permission:communication.create')->name('school-admin.communication.templates.store');
    Route::patch('/workspace/modules/communication/templates/{template}', [CommunicationController::class, 'updateTemplate'])
        ->whereNumber('template')->middleware('permission:communication.update')->name('school-admin.communication.templates.update');

    Route::post('/workspace/modules/communication/messages', [CommunicationController::class, 'storeMessage'])
        ->middleware('permission:communication.create')->name('school-admin.communication.messages.store');
    Route::post('/workspace/modules/communication/messages/{message}/send', [CommunicationController::class, 'sendMessage'])
        ->whereNumber('message')->middleware('permission:communication.update')->name('school-admin.communication.messages.send');
    Route::post('/workspace/modules/communication/messages/{message}/schedule', [CommunicationController::class, 'scheduleMessage'])
        ->whereNumber('message')->middleware('permission:communication.update')->name('school-admin.communication.messages.schedule');
    Route::post('/workspace/modules/communication/messages/{message}/cancel', [CommunicationController::class, 'cancelMessage'])
        ->whereNumber('message')->middleware('permission:communication.update')->name('school-admin.communication.messages.cancel');
    Route::post('/workspace/modules/communication/messages/dispatch-due', [CommunicationController::class, 'dispatchDue'])
        ->middleware('permission:communication.update')->name('school-admin.communication.messages.dispatch-due');

    Route::post('/workspace/modules/communication/deliveries/{delivery}/read', [CommunicationController::class, 'markDeliveryRead'])
        ->whereNumber('delivery')->middleware('permission:communication.view')->name('school-admin.communication.deliveries.read');
});
