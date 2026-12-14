<?php

use App\Http\Controllers\Api\V1\PayrollManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/payroll')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member', 'permission'])->group(function (): void {
    Route::get('/dashboard', [PayrollManagementController::class, 'dashboard']);
    Route::get('/employees', [PayrollManagementController::class, 'employees']);

    Route::get('/structures', [PayrollManagementController::class, 'structures']);
    Route::post('/structures', [PayrollManagementController::class, 'storeStructure']);
    Route::patch('/structures/{id}', [PayrollManagementController::class, 'updateStructure'])->whereNumber('id');

    Route::get('/runs', [PayrollManagementController::class, 'runs']);
    Route::post('/runs', [PayrollManagementController::class, 'storeRun']);
    Route::post('/runs/{id}/generate', [PayrollManagementController::class, 'generateRun'])->whereNumber('id');
    Route::post('/runs/{id}/approve', [PayrollManagementController::class, 'approveRun'])->whereNumber('id');
    Route::post('/runs/{id}/pay', [PayrollManagementController::class, 'payRun'])->whereNumber('id');
    Route::post('/runs/{id}/cancel', [PayrollManagementController::class, 'cancelRun'])->whereNumber('id');

    Route::get('/payslips', [PayrollManagementController::class, 'payslips']);
    Route::get('/payslips/{id}', [PayrollManagementController::class, 'showPayslip'])->whereNumber('id');
});
