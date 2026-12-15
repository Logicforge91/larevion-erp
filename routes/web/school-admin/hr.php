<?php

use App\Http\Controllers\HrController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,super_admin,principal,accountant,hr', 'subscription.module', 'module.permission:hr'])->group(function (): void {
    Route::patch('/hr/employees/{user}', [HrController::class, 'updateEmployee'])
        ->whereNumber('user')->middleware('permission')->name('school-admin.hr.employees.update');

    Route::post('/hr/designations', [HrController::class, 'storeDesignation'])
        ->middleware('permission')->name('school-admin.hr.designations.store');
    Route::patch('/hr/designations/{designation}', [HrController::class, 'updateDesignation'])
        ->whereNumber('designation')->middleware('permission')->name('school-admin.hr.designations.update');
    Route::post('/hr/designations/{designation}/assign', [HrController::class, 'assignDesignation'])
        ->whereNumber('designation')->middleware('permission')->name('school-admin.hr.designations.assign');

    Route::post('/hr/certifications', [HrController::class, 'storeCertification'])
        ->middleware('permission')->name('school-admin.hr.certifications.store');
    Route::patch('/hr/certifications/{certification}', [HrController::class, 'updateCertification'])
        ->whereNumber('certification')->middleware('permission')->name('school-admin.hr.certifications.update');

    Route::post('/hr/job-openings', [HrController::class, 'storeJobOpening'])
        ->middleware('permission')->name('school-admin.hr.job-openings.store');
    Route::patch('/hr/job-openings/{opening}', [HrController::class, 'updateJobOpening'])
        ->whereNumber('opening')->middleware('permission')->name('school-admin.hr.job-openings.update');

    Route::post('/hr/job-applications', [HrController::class, 'storeJobApplication'])
        ->middleware('permission')->name('school-admin.hr.job-applications.store');
    Route::post('/hr/job-applications/{application}/advance', [HrController::class, 'advanceJobApplication'])
        ->whereNumber('application')->middleware('permission')->name('school-admin.hr.job-applications.advance');

    Route::post('/hr/onboardings', [HrController::class, 'storeOnboarding'])
        ->middleware('permission')->name('school-admin.hr.onboardings.store');
    Route::post('/hr/onboardings/{onboarding}/tasks', [HrController::class, 'storeOnboardingTask'])
        ->whereNumber('onboarding')->middleware('permission')->name('school-admin.hr.onboardings.tasks.store');
    Route::post('/hr/onboarding-tasks/{task}/complete', [HrController::class, 'completeOnboardingTask'])
        ->whereNumber('task')->middleware('permission')->name('school-admin.hr.onboarding-tasks.complete');

    Route::post('/hr/offboardings', [HrController::class, 'storeOffboarding'])
        ->middleware('permission')->name('school-admin.hr.offboardings.store');
    Route::patch('/hr/offboardings/{offboarding}', [HrController::class, 'updateOffboarding'])
        ->whereNumber('offboarding')->middleware('permission')->name('school-admin.hr.offboardings.update');
    Route::post('/hr/offboardings/{offboarding}/approve', [HrController::class, 'approveOffboarding'])
        ->whereNumber('offboarding')->middleware('permission')->name('school-admin.hr.offboardings.approve');
    Route::post('/hr/offboardings/{offboarding}/complete', [HrController::class, 'completeOffboarding'])
        ->whereNumber('offboarding')->middleware('permission')->name('school-admin.hr.offboardings.complete');
    Route::post('/hr/offboardings/{offboarding}/cancel', [HrController::class, 'cancelOffboarding'])
        ->whereNumber('offboarding')->middleware('permission')->name('school-admin.hr.offboardings.cancel');

    Route::post('/hr/leaves', [HrController::class, 'storeLeave'])
        ->middleware('permission')->name('school-admin.hr.leaves.store');
    Route::post('/hr/leaves/{leave}/review', [HrController::class, 'reviewLeave'])
        ->whereNumber('leave')->middleware('permission')->name('school-admin.hr.leaves.review');
});
