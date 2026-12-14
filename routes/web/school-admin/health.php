<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,super_admin,principal', 'subscription.module', 'module.permission:health'])->group(function (): void {
    Route::post('/workspace/modules/health/medical-records', [HealthController::class, 'storeMedicalRecord'])
        ->middleware('permission:health.create')->name('school-admin.health.medical-records.store');

    Route::post('/workspace/modules/health/emergency-contacts', [HealthController::class, 'storeEmergencyContact'])
        ->middleware('permission:health.create')->name('school-admin.health.emergency-contacts.store');
    Route::patch('/workspace/modules/health/emergency-contacts/{contact}', [HealthController::class, 'updateEmergencyContact'])
        ->whereNumber('contact')->middleware('permission:health.update')->name('school-admin.health.emergency-contacts.update');
    Route::delete('/workspace/modules/health/emergency-contacts/{contact}', [HealthController::class, 'destroyEmergencyContact'])
        ->whereNumber('contact')->middleware('permission:health.delete')->name('school-admin.health.emergency-contacts.destroy');

    Route::post('/workspace/modules/health/clinic-visits', [HealthController::class, 'storeClinicVisit'])
        ->middleware('permission:health.create')->name('school-admin.health.clinic-visits.store');
    Route::patch('/workspace/modules/health/clinic-visits/{visit}', [HealthController::class, 'updateClinicVisit'])
        ->whereNumber('visit')->middleware('permission:health.update')->name('school-admin.health.clinic-visits.update');
    Route::post('/workspace/modules/health/clinic-visits/{visit}/discharge', [HealthController::class, 'dischargeVisit'])
        ->whereNumber('visit')->middleware('permission:health.update')->name('school-admin.health.clinic-visits.discharge');
    Route::post('/workspace/modules/health/clinic-visits/{visit}/refer', [HealthController::class, 'referVisit'])
        ->whereNumber('visit')->middleware('permission:health.update')->name('school-admin.health.clinic-visits.refer');

    Route::post('/workspace/modules/health/incidents', [HealthController::class, 'storeIncident'])
        ->middleware('permission:health.create')->name('school-admin.health.incidents.store');
    Route::patch('/workspace/modules/health/incidents/{incident}', [HealthController::class, 'updateIncident'])
        ->whereNumber('incident')->middleware('permission:health.update')->name('school-admin.health.incidents.update');
    Route::post('/workspace/modules/health/incidents/{incident}/status', [HealthController::class, 'transitionIncident'])
        ->whereNumber('incident')->middleware('permission:health.update')->name('school-admin.health.incidents.status');
});
