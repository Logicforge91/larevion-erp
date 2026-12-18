<?php

use App\Http\Controllers\ApprovalWorkflowController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/approval-requests', [ApprovalWorkflowController::class, 'inbox'])->middleware('permission')->name('api.approval-requests.index');
    Route::post('/approval-requests', [ApprovalWorkflowController::class, 'submit'])->middleware('permission')->name('api.approval-requests.store');
    Route::post('/approval-requests/{approvalRequest}/action', [ApprovalWorkflowController::class, 'act'])
        ->whereNumber('approvalRequest')
        ->middleware('permission')
        ->name('api.approval-requests.action');
    Route::post('/approval-requests/{approvalRequest}/resubmit', [ApprovalWorkflowController::class, 'resubmit'])
        ->whereNumber('approvalRequest')
        ->middleware('permission')
        ->name('api.approval-requests.resubmit');
});
