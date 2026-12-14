<?php

use App\Http\Controllers\Api\V1\AssignmentManagementController;
use Illuminate\Support\Facades\Route;

$registerAssignmentRoutes = static function (): void {
    Route::get('/assignments', [AssignmentManagementController::class, 'index'])->middleware('permission');
    Route::post('/assignments', [AssignmentManagementController::class, 'store'])->middleware('permission');
    Route::get('/assignments/{id}', [AssignmentManagementController::class, 'show'])->middleware('permission')->whereNumber('id');
    Route::patch('/assignments/{id}', [AssignmentManagementController::class, 'update'])->middleware('permission')->whereNumber('id');
    Route::delete('/assignments/{id}', [AssignmentManagementController::class, 'destroy'])->middleware('permission')->whereNumber('id');
    Route::post('/assignments/{id}/publish', [AssignmentManagementController::class, 'publish'])->middleware('permission')->whereNumber('id');
    Route::post('/assignments/{id}/submit', [AssignmentManagementController::class, 'submit'])->middleware('permission')->whereNumber('id');
    Route::post('/assignments/{id}/submissions', [AssignmentManagementController::class, 'submit'])->middleware('permission')->whereNumber('id');
    Route::post('/assignments/{id}/evaluate', [AssignmentManagementController::class, 'evaluate'])->middleware('permission')->whereNumber('id');
    Route::patch('/submissions/{id}/evaluation', [AssignmentManagementController::class, 'evaluateSubmission'])->middleware('permission')->whereNumber('id');
    Route::post('/assignments/{id}/attachments', [AssignmentManagementController::class, 'storeAttachments'])->middleware('permission')->whereNumber('id');
    Route::get('/assignments/{assignment}/attachments/{attachment}/download', [AssignmentManagementController::class, 'downloadAttachment'])
        ->whereNumber(['assignment', 'attachment'])
        ->middleware(['permission', 'subscription.feature:assignments']);
};

Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerAssignmentRoutes);
