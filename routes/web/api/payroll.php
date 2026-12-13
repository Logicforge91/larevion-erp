<?php

use App\Http\Controllers\Api\V1\PayrollManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/payroll')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [PayrollManagementController::class, 'dashboard'])->middleware('permission');
    Route::get('/employees', [PayrollManagementController::class, 'employees'])->middleware('permission');

    Route::get('/structures', [PayrollManagementController::class, 'structures'])->middleware('permission');
    Route::post('/structures', [PayrollManagementController::class, 'storeStructure'])->middleware('permission');
    Route::patch('/structures/{id}', [PayrollManagementController::class, 'updateStructure'])->whereNumber('id')->middleware('permission');

    Route::get('/runs', [PayrollManagementController::class, 'runs'])->middleware('permission');
    Route::post('/runs', [PayrollManagementController::class, 'storeRun'])->middleware('permission');
    Route::post('/runs/{id}/generate', [PayrollManagementController::class, 'generateRun'])->whereNumber('id')->middleware('permission');
    Route::post('/runs/{id}/approve', [PayrollManagementController::class, 'approveRun'])->whereNumber('id')->middleware('permission');
    Route::post('/runs/{id}/pay', [PayrollManagementController::class, 'payRun'])->whereNumber('id')->middleware('permission');
    Route::post('/runs/{id}/cancel', [PayrollManagementController::class, 'cancelRun'])->whereNumber('id')->middleware('permission');

    Route::get('/payslips', [PayrollManagementController::class, 'payslips'])->middleware('permission');
    Route::get('/payslips/{id}', [PayrollManagementController::class, 'showPayslip'])->whereNumber('id')->middleware('permission');
});
