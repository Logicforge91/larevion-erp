<?php

use App\Http\Controllers\Api\V1\HealthManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/health')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member', 'permission'])->group(function (): void {
    Route::get('/dashboard', [HealthManagementController::class, 'dashboard']);

    Route::get('/medical-records', [HealthManagementController::class, 'medicalRecords']);
    Route::post('/students/{id}/medical-records', [HealthManagementController::class, 'storeMedicalRecord'])->whereNumber('id');

    Route::get('/emergency-contacts', [HealthManagementController::class, 'emergencyContacts']);
    Route::post('/emergency-contacts', [HealthManagementController::class, 'storeEmergencyContact']);
    Route::patch('/emergency-contacts/{id}', [HealthManagementController::class, 'updateEmergencyContact'])->whereNumber('id');
    Route::delete('/emergency-contacts/{id}', [HealthManagementController::class, 'destroyEmergencyContact'])->whereNumber('id');

    Route::get('/clinic-visits', [HealthManagementController::class, 'clinicVisits']);
    Route::post('/clinic-visits', [HealthManagementController::class, 'storeClinicVisit']);
    Route::patch('/clinic-visits/{id}', [HealthManagementController::class, 'updateClinicVisit'])->whereNumber('id');
    Route::post('/clinic-visits/{id}/discharge', [HealthManagementController::class, 'dischargeVisit'])->whereNumber('id');
    Route::post('/clinic-visits/{id}/refer', [HealthManagementController::class, 'referVisit'])->whereNumber('id');

    Route::get('/incidents', [HealthManagementController::class, 'incidents']);
    Route::post('/incidents', [HealthManagementController::class, 'storeIncident']);
    Route::patch('/incidents/{id}', [HealthManagementController::class, 'updateIncident'])->whereNumber('id');
    Route::post('/incidents/{id}/status', [HealthManagementController::class, 'transitionIncident'])->whereNumber('id');
});
