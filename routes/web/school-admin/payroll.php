<?php

use App\Http\Controllers\PayrollController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,hr,super_admin,principal,accountant', 'subscription.module', 'module.permission:payroll'])->group(function (): void {
    Route::post('/workspace/modules/payroll/structures', [PayrollController::class, 'storeStructure'])
        ->middleware('permission:payroll.create')->name('school-admin.payroll.structures.store');
    Route::patch('/workspace/modules/payroll/structures/{structure}', [PayrollController::class, 'updateStructure'])
        ->whereNumber('structure')->middleware('permission:payroll.update')->name('school-admin.payroll.structures.update');

    Route::post('/workspace/modules/payroll/runs', [PayrollController::class, 'storeRun'])
        ->middleware('permission:payroll.create')->name('school-admin.payroll.runs.store');
    Route::post('/workspace/modules/payroll/runs/{run}/generate', [PayrollController::class, 'generateRun'])
        ->whereNumber('run')->middleware('permission:payroll.create')->name('school-admin.payroll.runs.generate');
    Route::post('/workspace/modules/payroll/runs/{run}/approve', [PayrollController::class, 'approveRun'])
        ->whereNumber('run')->middleware('permission:payroll.update')->name('school-admin.payroll.runs.approve');
    Route::post('/workspace/modules/payroll/runs/{run}/pay', [PayrollController::class, 'payRun'])
        ->whereNumber('run')->middleware('permission:payroll.update')->name('school-admin.payroll.runs.pay');
    Route::post('/workspace/modules/payroll/runs/{run}/cancel', [PayrollController::class, 'cancelRun'])
        ->whereNumber('run')->middleware('permission:payroll.update')->name('school-admin.payroll.runs.cancel');
});
