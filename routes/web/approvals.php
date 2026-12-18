<?php

use App\Http\Controllers\ApprovalWorkflowController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/approval-requests', [ApprovalWorkflowController::class, 'inbox'])
        ->middleware('permission')
        ->name('approval-requests.index');
    Route::post('/approval-requests/{approvalRequest}/action', [ApprovalWorkflowController::class, 'act'])
        ->whereNumber('approvalRequest')
        ->middleware('permission')
        ->name('approval-requests.action');
    Route::post('/approval-requests/{approvalRequest}/resubmit', [ApprovalWorkflowController::class, 'resubmit'])
        ->whereNumber('approvalRequest')
        ->middleware('permission')
        ->name('approval-requests.resubmit');
});

Route::middleware(['auth', 'platform.permission'])->group(function (): void {
    Route::post('/approval-workflows', [ApprovalWorkflowController::class, 'storeWorkflow'])->name('approval-workflows.store');
    Route::patch('/approval-workflows/{id}', [ApprovalWorkflowController::class, 'updateWorkflow'])->whereNumber('id')->name('approval-workflows.update');
    Route::delete('/approval-workflows/{id}', [ApprovalWorkflowController::class, 'destroyWorkflow'])->whereNumber('id')->name('approval-workflows.destroy');
});
