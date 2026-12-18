<?php

use App\Http\Controllers\Api\V1\CommunicationManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/communication')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member', 'permission'])->group(function (): void {
    Route::get('/dashboard', [CommunicationManagementController::class, 'dashboard']);
    Route::get('/recipient-preview', [CommunicationManagementController::class, 'recipientPreview']);

    Route::get('/announcements', [CommunicationManagementController::class, 'announcements']);
    Route::post('/announcements', [CommunicationManagementController::class, 'storeAnnouncement']);
    Route::patch('/announcements/{id}', [CommunicationManagementController::class, 'updateAnnouncement'])->whereNumber('id');
    Route::post('/announcements/{id}/publish', [CommunicationManagementController::class, 'publishAnnouncement'])->whereNumber('id');
    Route::post('/announcements/{id}/archive', [CommunicationManagementController::class, 'archiveAnnouncement'])->whereNumber('id');

    Route::get('/templates', [CommunicationManagementController::class, 'templates']);
    Route::post('/templates', [CommunicationManagementController::class, 'storeTemplate']);
    Route::patch('/templates/{id}', [CommunicationManagementController::class, 'updateTemplate'])->whereNumber('id');

    Route::get('/messages', [CommunicationManagementController::class, 'messages']);
    Route::post('/messages', [CommunicationManagementController::class, 'storeMessage']);
    Route::post('/messages/{id}/send', [CommunicationManagementController::class, 'sendMessage'])->whereNumber('id');
    Route::post('/messages/{id}/schedule', [CommunicationManagementController::class, 'scheduleMessage'])->whereNumber('id');
    Route::post('/messages/{id}/cancel', [CommunicationManagementController::class, 'cancelMessage'])->whereNumber('id');
    Route::post('/messages/dispatch-due', [CommunicationManagementController::class, 'dispatchDue']);

    Route::get('/deliveries', [CommunicationManagementController::class, 'deliveries']);
    Route::get('/notification-delivery-logs', [CommunicationManagementController::class, 'notificationDeliveryLogs']);
    Route::get('/inbox', [CommunicationManagementController::class, 'inbox']);
    Route::post('/deliveries/{id}/read', [CommunicationManagementController::class, 'markDeliveryRead'])->whereNumber('id');
});
