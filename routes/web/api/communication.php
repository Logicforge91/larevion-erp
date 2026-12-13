<?php

use App\Http\Controllers\Api\V1\CommunicationManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/communication')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [CommunicationManagementController::class, 'dashboard'])->middleware('permission:communication.view');
    Route::get('/recipient-preview', [CommunicationManagementController::class, 'recipientPreview'])->middleware('permission:communication.view');

    Route::get('/announcements', [CommunicationManagementController::class, 'announcements'])->middleware('permission:communication.view');
    Route::post('/announcements', [CommunicationManagementController::class, 'storeAnnouncement'])->middleware('permission:communication.create');
    Route::patch('/announcements/{id}', [CommunicationManagementController::class, 'updateAnnouncement'])->whereNumber('id')->middleware('permission:communication.update');
    Route::post('/announcements/{id}/publish', [CommunicationManagementController::class, 'publishAnnouncement'])->whereNumber('id')->middleware('permission:communication.update');
    Route::post('/announcements/{id}/archive', [CommunicationManagementController::class, 'archiveAnnouncement'])->whereNumber('id')->middleware('permission:communication.update');

    Route::get('/templates', [CommunicationManagementController::class, 'templates'])->middleware('permission:communication.view');
    Route::post('/templates', [CommunicationManagementController::class, 'storeTemplate'])->middleware('permission:communication.create');
    Route::patch('/templates/{id}', [CommunicationManagementController::class, 'updateTemplate'])->whereNumber('id')->middleware('permission:communication.update');

    Route::get('/messages', [CommunicationManagementController::class, 'messages'])->middleware('permission:communication.view');
    Route::post('/messages', [CommunicationManagementController::class, 'storeMessage'])->middleware('permission:communication.create');
    Route::post('/messages/{id}/send', [CommunicationManagementController::class, 'sendMessage'])->whereNumber('id')->middleware('permission:communication.update');
    Route::post('/messages/{id}/schedule', [CommunicationManagementController::class, 'scheduleMessage'])->whereNumber('id')->middleware('permission:communication.update');
    Route::post('/messages/{id}/cancel', [CommunicationManagementController::class, 'cancelMessage'])->whereNumber('id')->middleware('permission:communication.update');
    Route::post('/messages/dispatch-due', [CommunicationManagementController::class, 'dispatchDue'])->middleware('permission:communication.update');

    Route::get('/deliveries', [CommunicationManagementController::class, 'deliveries'])->middleware('permission:communication.view');
    Route::get('/inbox', [CommunicationManagementController::class, 'inbox'])->middleware('permission:communication.view');
    Route::post('/deliveries/{id}/read', [CommunicationManagementController::class, 'markDeliveryRead'])->whereNumber('id')->middleware('permission:communication.view');
});
