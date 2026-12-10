<?php

use App\Http\Controllers\Api\V1\AssignmentManagementController;
use Illuminate\Support\Facades\Route;

$registerAssignmentRoutes = static function (): void {
    Route::get('/assignments', [AssignmentManagementController::class, 'index'])->middleware(['permission:assignments.view', 'subscription.feature:assignments']);
    Route::post('/assignments', [AssignmentManagementController::class, 'store'])->middleware(['permission:assignments.create', 'subscription.feature:assignments']);
    Route::get('/assignments/{id}', [AssignmentManagementController::class, 'show'])->whereNumber('id')->middleware(['permission:assignments.view', 'subscription.feature:assignments']);
    Route::patch('/assignments/{id}', [AssignmentManagementController::class, 'update'])->whereNumber('id')->middleware(['permission:assignments.update', 'subscription.feature:assignments']);
    Route::delete('/assignments/{id}', [AssignmentManagementController::class, 'destroy'])->whereNumber('id')->middleware(['permission:assignments.update', 'subscription.feature:assignments']);
    Route::post('/assignments/{id}/publish', [AssignmentManagementController::class, 'publish'])->whereNumber('id')->middleware(['permission:assignments.publish', 'subscription.feature:assignments']);
    Route::post('/assignments/{id}/submit', [AssignmentManagementController::class, 'submit'])->whereNumber('id')->middleware(['permission:assignments.submit', 'subscription.feature:assignments']);
    Route::post('/assignments/{id}/submissions', [AssignmentManagementController::class, 'submit'])->whereNumber('id')->middleware(['permission:assignments.submit', 'subscription.feature:assignments']);
    Route::post('/assignments/{id}/evaluate', [AssignmentManagementController::class, 'evaluate'])->whereNumber('id')->middleware(['permission:assignments.evaluate', 'subscription.feature:assignments']);
    Route::patch('/submissions/{id}/evaluation', [AssignmentManagementController::class, 'evaluateSubmission'])->whereNumber('id')->middleware(['permission:assignments.evaluate', 'subscription.feature:assignments']);
    Route::post('/assignments/{id}/attachments', [AssignmentManagementController::class, 'storeAttachments'])->whereNumber('id')->middleware(['permission:assignments.update', 'subscription.feature:assignments']);
    Route::get('/assignments/{assignment}/attachments/{attachment}/download', [AssignmentManagementController::class, 'downloadAttachment'])
        ->whereNumber(['assignment', 'attachment'])
        ->middleware(['permission:assignments.view', 'subscription.feature:assignments']);
};

Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerAssignmentRoutes);
Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerAssignmentRoutes);
