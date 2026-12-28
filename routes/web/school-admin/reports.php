<?php

use App\Http\Controllers\SchoolAdmin\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth', 'tenant.resolve', 'tenant.member',
    'role:school_admin,school_owner,super_admin,principal,accountant,hr,transport_manager',
    'subscription.module',
])->group(function (): void {
    Route::get('/reports', fn () => redirect()->route('school-admin.reports.screen', ['screen' => 'preview']))
        ->middleware('module.permission:reports')
        ->name('school-admin.reports.index');
    Route::get('/reports/{screen}', [ReportController::class, 'show'])
        ->whereIn('screen', ['attendance-reports', 'academic-reports', 'hr-payroll', 'transport-reports', 'inventory-reports', 'vendor-reports', 'preview', 'export'])
        ->defaults('module', 'reports')
        ->middleware('module.permission:reports')
        ->name('school-admin.reports.screen');
    Route::get('/reports/{screen}/export/{format}', [ReportController::class, 'export'])
        ->whereIn('screen', ['attendance-reports', 'academic-reports', 'hr-payroll', 'transport-reports', 'inventory-reports', 'vendor-reports'])
        ->whereIn('format', ['pdf', 'excel'])
        ->defaults('module', 'reports')
        ->middleware('module.permission:reports')
        ->name('school-admin.reports.export');
    Route::post('/reports/schedules', [ReportController::class, 'storeSchedule'])
        ->middleware('module.permission:reports')
        ->name('school-admin.reports.schedules.store');
    Route::delete('/reports/schedules/{schedule}', [ReportController::class, 'destroySchedule'])
        ->whereNumber('schedule')
        ->middleware('module.permission:reports')
        ->name('school-admin.reports.schedules.destroy');
    Route::get('/reports/exports/{task}/download', [ReportController::class, 'downloadTask'])
        ->whereUuid('task')
        ->middleware('module.permission:reports')
        ->name('school-admin.reports.exports.download');
});
