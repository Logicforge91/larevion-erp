<?php

use App\Http\Controllers\Api\V1\PayrollManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/payroll')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [PayrollManagementController::class, 'dashboard'])->middleware('permission:payroll.view');
    Route::get('/employees', [PayrollManagementController::class, 'employees'])->middleware('permission:payroll.view');

    Route::get('/structures', [PayrollManagementController::class, 'structures'])->middleware('permission:payroll.view');
    Route::post('/structures', [PayrollManagementController::class, 'storeStructure'])->middleware('permission:payroll.create');
    Route::patch('/structures/{id}', [PayrollManagementController::class, 'updateStructure'])->whereNumber('id')->middleware('permission:payroll.update');

    Route::get('/runs', [PayrollManagementController::class, 'runs'])->middleware('permission:payroll.view');
    Route::post('/runs', [PayrollManagementController::class, 'storeRun'])->middleware('permission:payroll.create');
    Route::post('/runs/{id}/generate', [PayrollManagementController::class, 'generateRun'])->whereNumber('id')->middleware('permission:payroll.create');
    Route::post('/runs/{id}/approve', [PayrollManagementController::class, 'approveRun'])->whereNumber('id')->middleware('permission:payroll.update');
    Route::post('/runs/{id}/pay', [PayrollManagementController::class, 'payRun'])->whereNumber('id')->middleware('permission:payroll.update');
    Route::post('/runs/{id}/cancel', [PayrollManagementController::class, 'cancelRun'])->whereNumber('id')->middleware('permission:payroll.update');

    Route::get('/payslips', [PayrollManagementController::class, 'payslips'])->middleware('permission:payroll.view');
    Route::get('/payslips/{id}', [PayrollManagementController::class, 'showPayslip'])->whereNumber('id')->middleware('permission:payroll.view');
});
