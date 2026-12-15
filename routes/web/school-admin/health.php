<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,super_admin,principal', 'subscription.module', 'module.permission:health'])->group(function (): void {
    Route::post('/health/medical-records', [HealthController::class, 'storeMedicalRecord'])
        ->middleware('permission')->name('school-admin.health.medical-records.store');

    Route::post('/health/emergency-contacts', [HealthController::class, 'storeEmergencyContact'])
        ->middleware('permission')->name('school-admin.health.emergency-contacts.store');
    Route::patch('/health/emergency-contacts/{contact}', [HealthController::class, 'updateEmergencyContact'])
        ->whereNumber('contact')->middleware('permission')->name('school-admin.health.emergency-contacts.update');
    Route::delete('/health/emergency-contacts/{contact}', [HealthController::class, 'destroyEmergencyContact'])
        ->whereNumber('contact')->middleware('permission')->name('school-admin.health.emergency-contacts.destroy');

    Route::post('/health/clinic-visits', [HealthController::class, 'storeClinicVisit'])
        ->middleware('permission')->name('school-admin.health.clinic-visits.store');
    Route::patch('/health/clinic-visits/{visit}', [HealthController::class, 'updateClinicVisit'])
        ->whereNumber('visit')->middleware('permission')->name('school-admin.health.clinic-visits.update');
    Route::post('/health/clinic-visits/{visit}/discharge', [HealthController::class, 'dischargeVisit'])
        ->whereNumber('visit')->middleware('permission')->name('school-admin.health.clinic-visits.discharge');
    Route::post('/health/clinic-visits/{visit}/refer', [HealthController::class, 'referVisit'])
        ->whereNumber('visit')->middleware('permission')->name('school-admin.health.clinic-visits.refer');

    Route::post('/health/incidents', [HealthController::class, 'storeIncident'])
        ->middleware('permission')->name('school-admin.health.incidents.store');
    Route::patch('/health/incidents/{incident}', [HealthController::class, 'updateIncident'])
        ->whereNumber('incident')->middleware('permission')->name('school-admin.health.incidents.update');
    Route::post('/health/incidents/{incident}/status', [HealthController::class, 'transitionIncident'])
        ->whereNumber('incident')->middleware('permission')->name('school-admin.health.incidents.status');
});
