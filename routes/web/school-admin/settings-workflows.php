<?php

use App\Http\Controllers\SchoolAdmin\SettingsWorkflowController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::post('/integrations/{school}/{integration}/webhook', [SettingsWorkflowController::class, 'webhook'])
    ->whereNumber(['school', 'integration'])
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->middleware('throttle:webhooks')
    ->name('school-admin.integrations.webhook');

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,super_admin,principal,accountant,hr', 'subscription.module'])->group(function (): void {
    Route::get('/settings/{screen}', [SettingsWorkflowController::class, 'show'])
        ->whereIn('screen', ['payment', 'documents', 'custom-fields', 'subscription', 'data-management', 'integrations'])
        ->middleware('module.permission:settings')
        ->defaults('module', 'settings')
        ->name('school-admin.settings.workflow');
    Route::post('/settings/payment/gateways', [SettingsWorkflowController::class, 'storeGateway'])->middleware('module.permission:settings')->name('school-admin.settings.gateways.store');
    Route::delete('/settings/payment/gateways/{gateway}', [SettingsWorkflowController::class, 'destroyGateway'])->whereNumber('gateway')->middleware('module.permission:settings')->name('school-admin.settings.gateways.destroy');
    Route::post('/settings/documents/templates', [SettingsWorkflowController::class, 'storeTemplate'])->middleware('module.permission:settings')->name('school-admin.settings.templates.store');
    Route::patch('/settings/documents/templates/{template}', [SettingsWorkflowController::class, 'updateTemplate'])->whereNumber('template')->middleware('module.permission:settings')->name('school-admin.settings.templates.update');
    Route::post('/settings/custom-fields', [SettingsWorkflowController::class, 'storeCustomField'])->middleware('module.permission:settings')->name('school-admin.settings.custom-fields.store');
    Route::patch('/settings/custom-fields/{field}', [SettingsWorkflowController::class, 'updateCustomField'])->whereNumber('field')->middleware('module.permission:settings')->name('school-admin.settings.custom-fields.update');
    Route::delete('/settings/custom-fields/{field}', [SettingsWorkflowController::class, 'destroyCustomField'])->whereNumber('field')->middleware('module.permission:settings')->name('school-admin.settings.custom-fields.destroy');
    Route::post('/settings/integrations', [SettingsWorkflowController::class, 'storeIntegration'])->middleware('module.permission:settings')->name('school-admin.settings.integrations.store');
    Route::delete('/settings/integrations/{integration}', [SettingsWorkflowController::class, 'destroyIntegration'])->whereNumber('integration')->middleware('module.permission:settings')->name('school-admin.settings.integrations.destroy');
    Route::post('/settings/data-management/backup', [SettingsWorkflowController::class, 'backup'])->middleware('module.permission:settings')->name('school-admin.settings.backup');
    Route::post('/settings/data-management/export/students', [SettingsWorkflowController::class, 'exportStudents'])->middleware('module.permission:settings')->name('school-admin.settings.export.students');
});
