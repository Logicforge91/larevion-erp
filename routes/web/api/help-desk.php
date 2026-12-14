<?php

use App\Http\Controllers\Api\V1\HelpDeskManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/help-desk')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member', 'permission'])->group(function (): void {
    Route::get('/dashboard', [HelpDeskManagementController::class, 'dashboard']);

    Route::get('/tickets', [HelpDeskManagementController::class, 'tickets']);
    Route::post('/tickets', [HelpDeskManagementController::class, 'storeTicket']);
    Route::get('/tickets/{id}', [HelpDeskManagementController::class, 'showTicket'])->whereNumber('id');
    Route::patch('/tickets/{id}', [HelpDeskManagementController::class, 'updateTicket'])->whereNumber('id');
    Route::post('/tickets/{id}/assign', [HelpDeskManagementController::class, 'assignTicket'])->whereNumber('id');
    Route::post('/tickets/{id}/status', [HelpDeskManagementController::class, 'transitionTicket'])->whereNumber('id');
    Route::delete('/tickets/{id}', [HelpDeskManagementController::class, 'destroyTicket'])->whereNumber('id');

    Route::get('/tickets/{id}/replies', [HelpDeskManagementController::class, 'replies'])->whereNumber('id');
    Route::post('/tickets/{id}/replies', [HelpDeskManagementController::class, 'storeReply'])->whereNumber('id');

    Route::get('/tickets/{id}/attachments', [HelpDeskManagementController::class, 'attachments'])->whereNumber('id');
    Route::post('/tickets/{id}/attachments', [HelpDeskManagementController::class, 'storeAttachment'])->whereNumber('id');
});
