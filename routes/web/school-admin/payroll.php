<?php

use App\Http\Controllers\PayrollController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,hr,super_admin,principal,accountant', 'subscription.module', 'module.permission:payroll'])->group(function (): void {
    Route::post('/payroll/structures', [PayrollController::class, 'storeStructure'])
        ->middleware('permission')->name('school-admin.payroll.structures.store');
    Route::patch('/payroll/structures/{structure}', [PayrollController::class, 'updateStructure'])
        ->whereNumber('structure')->middleware('permission')->name('school-admin.payroll.structures.update');

    Route::post('/payroll/runs', [PayrollController::class, 'storeRun'])
        ->middleware('permission')->name('school-admin.payroll.runs.store');
    Route::post('/payroll/runs/{run}/generate', [PayrollController::class, 'generateRun'])
        ->whereNumber('run')->middleware('permission')->name('school-admin.payroll.runs.generate');
    Route::post('/payroll/runs/{run}/approve', [PayrollController::class, 'approveRun'])
        ->whereNumber('run')->middleware('permission')->name('school-admin.payroll.runs.approve');
    Route::post('/payroll/runs/{run}/pay', [PayrollController::class, 'payRun'])
        ->whereNumber('run')->middleware('permission')->name('school-admin.payroll.runs.pay');
    Route::post('/payroll/runs/{run}/cancel', [PayrollController::class, 'cancelRun'])
        ->whereNumber('run')->middleware('permission')->name('school-admin.payroll.runs.cancel');
});
