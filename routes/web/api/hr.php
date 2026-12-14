<?php

use App\Http\Controllers\Api\V1\HrManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/hr')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member', 'permission'])->group(function (): void {
    Route::get('/dashboard', [HrManagementController::class, 'dashboard']);

    Route::get('/employees', [HrManagementController::class, 'employees']);
    Route::get('/employees/{id}', [HrManagementController::class, 'showEmployee'])->whereNumber('id');
    Route::patch('/employees/{id}', [HrManagementController::class, 'updateEmployee'])->whereNumber('id');

    Route::get('/designations', [HrManagementController::class, 'designations']);
    Route::post('/designations', [HrManagementController::class, 'storeDesignation']);
    Route::patch('/designations/{id}', [HrManagementController::class, 'updateDesignation'])->whereNumber('id');
    Route::post('/designations/{id}/assign', [HrManagementController::class, 'assignDesignation'])->whereNumber('id');

    Route::get('/certifications', [HrManagementController::class, 'certifications']);
    Route::post('/certifications', [HrManagementController::class, 'storeCertification']);
    Route::patch('/certifications/{id}', [HrManagementController::class, 'updateCertification'])->whereNumber('id');

    Route::get('/job-openings', [HrManagementController::class, 'jobOpenings']);
    Route::get('/job-openings/{id}', [HrManagementController::class, 'showJobOpening'])->whereNumber('id');
    Route::post('/job-openings', [HrManagementController::class, 'storeJobOpening']);
    Route::patch('/job-openings/{id}', [HrManagementController::class, 'updateJobOpening'])->whereNumber('id');

    Route::get('/job-applications', [HrManagementController::class, 'jobApplications']);
    Route::post('/job-applications', [HrManagementController::class, 'storeJobApplication']);
    Route::post('/job-applications/{id}/advance', [HrManagementController::class, 'advanceJobApplication'])->whereNumber('id');

    Route::get('/onboardings', [HrManagementController::class, 'onboardings']);
    Route::post('/onboardings', [HrManagementController::class, 'storeOnboarding']);
    Route::post('/onboardings/{id}/tasks', [HrManagementController::class, 'storeOnboardingTask'])->whereNumber('id');
    Route::post('/onboarding-tasks/{id}/complete', [HrManagementController::class, 'completeOnboardingTask'])->whereNumber('id');

    Route::get('/offboardings', [HrManagementController::class, 'offboardings']);
    Route::post('/offboardings', [HrManagementController::class, 'storeOffboarding']);
    Route::patch('/offboardings/{id}', [HrManagementController::class, 'updateOffboarding'])->whereNumber('id');
    Route::post('/offboardings/{id}/approve', [HrManagementController::class, 'approveOffboarding'])->whereNumber('id');
    Route::post('/offboardings/{id}/complete', [HrManagementController::class, 'completeOffboarding'])->whereNumber('id');
    Route::post('/offboardings/{id}/cancel', [HrManagementController::class, 'cancelOffboarding'])->whereNumber('id');

    Route::get('/leaves', [HrManagementController::class, 'leaves']);
    Route::post('/leaves', [HrManagementController::class, 'storeLeave']);
    Route::post('/leaves/{id}/review', [HrManagementController::class, 'reviewLeave'])->whereNumber('id');
});
