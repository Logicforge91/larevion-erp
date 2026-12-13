<?php

use App\Http\Controllers\Api\V1\HrManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/hr')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [HrManagementController::class, 'dashboard'])->middleware('permission:hr.view');

    Route::get('/employees', [HrManagementController::class, 'employees'])->middleware('permission:hr.view');
    Route::get('/employees/{id}', [HrManagementController::class, 'showEmployee'])->whereNumber('id')->middleware('permission:hr.view');
    Route::patch('/employees/{id}', [HrManagementController::class, 'updateEmployee'])->whereNumber('id')->middleware('permission:hr.update');

    Route::get('/designations', [HrManagementController::class, 'designations'])->middleware('permission:hr.view');
    Route::post('/designations', [HrManagementController::class, 'storeDesignation'])->middleware('permission:hr.create');
    Route::patch('/designations/{id}', [HrManagementController::class, 'updateDesignation'])->whereNumber('id')->middleware('permission:hr.update');
    Route::post('/designations/{id}/assign', [HrManagementController::class, 'assignDesignation'])->whereNumber('id')->middleware('permission:hr.update');

    Route::get('/certifications', [HrManagementController::class, 'certifications'])->middleware('permission:hr.view');
    Route::post('/certifications', [HrManagementController::class, 'storeCertification'])->middleware('permission:hr.create');
    Route::patch('/certifications/{id}', [HrManagementController::class, 'updateCertification'])->whereNumber('id')->middleware('permission:hr.update');

    Route::get('/job-openings', [HrManagementController::class, 'jobOpenings'])->middleware('permission:hr.view');
    Route::get('/job-openings/{id}', [HrManagementController::class, 'showJobOpening'])->whereNumber('id')->middleware('permission:hr.view');
    Route::post('/job-openings', [HrManagementController::class, 'storeJobOpening'])->middleware('permission:hr.create');
    Route::patch('/job-openings/{id}', [HrManagementController::class, 'updateJobOpening'])->whereNumber('id')->middleware('permission:hr.update');

    Route::get('/job-applications', [HrManagementController::class, 'jobApplications'])->middleware('permission:hr.view');
    Route::post('/job-applications', [HrManagementController::class, 'storeJobApplication'])->middleware('permission:hr.create');
    Route::post('/job-applications/{id}/advance', [HrManagementController::class, 'advanceJobApplication'])->whereNumber('id')->middleware('permission:hr.update');

    Route::get('/onboardings', [HrManagementController::class, 'onboardings'])->middleware('permission:hr.view');
    Route::post('/onboardings', [HrManagementController::class, 'storeOnboarding'])->middleware('permission:hr.create');
    Route::post('/onboardings/{id}/tasks', [HrManagementController::class, 'storeOnboardingTask'])->whereNumber('id')->middleware('permission:hr.create');
    Route::post('/onboarding-tasks/{id}/complete', [HrManagementController::class, 'completeOnboardingTask'])->whereNumber('id')->middleware('permission:hr.update');

    Route::get('/offboardings', [HrManagementController::class, 'offboardings'])->middleware('permission:hr.view');
    Route::post('/offboardings', [HrManagementController::class, 'storeOffboarding'])->middleware('permission:hr.create');
    Route::patch('/offboardings/{id}', [HrManagementController::class, 'updateOffboarding'])->whereNumber('id')->middleware('permission:hr.update');
    Route::post('/offboardings/{id}/approve', [HrManagementController::class, 'approveOffboarding'])->whereNumber('id')->middleware('permission:hr.update');
    Route::post('/offboardings/{id}/complete', [HrManagementController::class, 'completeOffboarding'])->whereNumber('id')->middleware('permission:hr.update');
    Route::post('/offboardings/{id}/cancel', [HrManagementController::class, 'cancelOffboarding'])->whereNumber('id')->middleware('permission:hr.update');

    Route::get('/leaves', [HrManagementController::class, 'leaves'])->middleware('permission:hr.view');
    Route::post('/leaves', [HrManagementController::class, 'storeLeave'])->middleware('permission:hr.create');
    Route::post('/leaves/{id}/review', [HrManagementController::class, 'reviewLeave'])->whereNumber('id')->middleware('permission:hr.update');
});
