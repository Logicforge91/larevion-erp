<?php

use App\Http\Controllers\Api\V1\NotificationCenterController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/notifications')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/', [NotificationCenterController::class, 'index']);
    Route::post('/read-all', [NotificationCenterController::class, 'markAllRead']);
    Route::post('/{id}/read', [NotificationCenterController::class, 'markRead']);
    Route::post('/{id}/unread', [NotificationCenterController::class, 'markUnread']);
    Route::get('/preferences', [NotificationCenterController::class, 'preferences']);
    Route::patch('/preferences', [NotificationCenterController::class, 'updatePreferences']);
    Route::get('/delivery-logs', [NotificationCenterController::class, 'deliveryLogs']);
});
