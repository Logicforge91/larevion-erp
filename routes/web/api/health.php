<?php

use App\Http\Controllers\Api\V1\HealthManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/health')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [HealthManagementController::class, 'dashboard'])->middleware('permission:health.view');

    Route::get('/medical-records', [HealthManagementController::class, 'medicalRecords'])->middleware('permission:health.view');
    Route::post('/students/{id}/medical-records', [HealthManagementController::class, 'storeMedicalRecord'])->whereNumber('id')->middleware('permission:health.create');

    Route::get('/emergency-contacts', [HealthManagementController::class, 'emergencyContacts'])->middleware('permission:health.view');
    Route::post('/emergency-contacts', [HealthManagementController::class, 'storeEmergencyContact'])->middleware('permission:health.create');
    Route::patch('/emergency-contacts/{id}', [HealthManagementController::class, 'updateEmergencyContact'])->whereNumber('id')->middleware('permission:health.update');
    Route::delete('/emergency-contacts/{id}', [HealthManagementController::class, 'destroyEmergencyContact'])->whereNumber('id')->middleware('permission:health.delete');

    Route::get('/clinic-visits', [HealthManagementController::class, 'clinicVisits'])->middleware('permission:health.view');
    Route::post('/clinic-visits', [HealthManagementController::class, 'storeClinicVisit'])->middleware('permission:health.create');
    Route::patch('/clinic-visits/{id}', [HealthManagementController::class, 'updateClinicVisit'])->whereNumber('id')->middleware('permission:health.update');
    Route::post('/clinic-visits/{id}/discharge', [HealthManagementController::class, 'dischargeVisit'])->whereNumber('id')->middleware('permission:health.update');
    Route::post('/clinic-visits/{id}/refer', [HealthManagementController::class, 'referVisit'])->whereNumber('id')->middleware('permission:health.update');

    Route::get('/incidents', [HealthManagementController::class, 'incidents'])->middleware('permission:health.view');
    Route::post('/incidents', [HealthManagementController::class, 'storeIncident'])->middleware('permission:health.create');
    Route::patch('/incidents/{id}', [HealthManagementController::class, 'updateIncident'])->whereNumber('id')->middleware('permission:health.update');
    Route::post('/incidents/{id}/status', [HealthManagementController::class, 'transitionIncident'])->whereNumber('id')->middleware('permission:health.update');
});
