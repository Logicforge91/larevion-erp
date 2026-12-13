<?php

use App\Http\Controllers\Api\V1\HelpDeskManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/help-desk')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [HelpDeskManagementController::class, 'dashboard'])->middleware('permission:help-desk.view');

    Route::get('/tickets', [HelpDeskManagementController::class, 'tickets'])->middleware('permission:help-desk.view');
    Route::post('/tickets', [HelpDeskManagementController::class, 'storeTicket'])->middleware('permission:help-desk.create');
    Route::get('/tickets/{id}', [HelpDeskManagementController::class, 'showTicket'])->whereNumber('id')->middleware('permission:help-desk.view');
    Route::patch('/tickets/{id}', [HelpDeskManagementController::class, 'updateTicket'])->whereNumber('id')->middleware('permission:help-desk.update');
    Route::post('/tickets/{id}/assign', [HelpDeskManagementController::class, 'assignTicket'])->whereNumber('id')->middleware('permission:help-desk.update');
    Route::post('/tickets/{id}/status', [HelpDeskManagementController::class, 'transitionTicket'])->whereNumber('id')->middleware('permission:help-desk.update');
    Route::delete('/tickets/{id}', [HelpDeskManagementController::class, 'destroyTicket'])->whereNumber('id')->middleware('permission:help-desk.delete');

    Route::get('/tickets/{id}/replies', [HelpDeskManagementController::class, 'replies'])->whereNumber('id')->middleware('permission:help-desk.view');
    Route::post('/tickets/{id}/replies', [HelpDeskManagementController::class, 'storeReply'])->whereNumber('id')->middleware('permission:help-desk.update');

    Route::get('/tickets/{id}/attachments', [HelpDeskManagementController::class, 'attachments'])->whereNumber('id')->middleware('permission:help-desk.view');
    Route::post('/tickets/{id}/attachments', [HelpDeskManagementController::class, 'storeAttachment'])->whereNumber('id')->middleware('permission:help-desk.update');
});
