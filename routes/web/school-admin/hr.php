<?php

use App\Http\Controllers\HrController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,super_admin,principal,accountant,hr', 'subscription.module', 'module.permission:hr'])->group(function (): void {
    Route::patch('/workspace/modules/hr/employees/{user}', [HrController::class, 'updateEmployee'])
        ->whereNumber('user')->middleware('permission:hr.update')->name('school-admin.hr.employees.update');

    Route::post('/workspace/modules/hr/designations', [HrController::class, 'storeDesignation'])
        ->middleware('permission:hr.create')->name('school-admin.hr.designations.store');
    Route::patch('/workspace/modules/hr/designations/{designation}', [HrController::class, 'updateDesignation'])
        ->whereNumber('designation')->middleware('permission:hr.update')->name('school-admin.hr.designations.update');
    Route::post('/workspace/modules/hr/designations/{designation}/assign', [HrController::class, 'assignDesignation'])
        ->whereNumber('designation')->middleware('permission:hr.update')->name('school-admin.hr.designations.assign');

    Route::post('/workspace/modules/hr/certifications', [HrController::class, 'storeCertification'])
        ->middleware('permission:hr.create')->name('school-admin.hr.certifications.store');
    Route::patch('/workspace/modules/hr/certifications/{certification}', [HrController::class, 'updateCertification'])
        ->whereNumber('certification')->middleware('permission:hr.update')->name('school-admin.hr.certifications.update');

    Route::post('/workspace/modules/hr/job-openings', [HrController::class, 'storeJobOpening'])
        ->middleware('permission:hr.create')->name('school-admin.hr.job-openings.store');
    Route::patch('/workspace/modules/hr/job-openings/{opening}', [HrController::class, 'updateJobOpening'])
        ->whereNumber('opening')->middleware('permission:hr.update')->name('school-admin.hr.job-openings.update');

    Route::post('/workspace/modules/hr/job-applications', [HrController::class, 'storeJobApplication'])
        ->middleware('permission:hr.create')->name('school-admin.hr.job-applications.store');
    Route::post('/workspace/modules/hr/job-applications/{application}/advance', [HrController::class, 'advanceJobApplication'])
        ->whereNumber('application')->middleware('permission:hr.update')->name('school-admin.hr.job-applications.advance');

    Route::post('/workspace/modules/hr/onboardings', [HrController::class, 'storeOnboarding'])
        ->middleware('permission:hr.create')->name('school-admin.hr.onboardings.store');
    Route::post('/workspace/modules/hr/onboardings/{onboarding}/tasks', [HrController::class, 'storeOnboardingTask'])
        ->whereNumber('onboarding')->middleware('permission:hr.create')->name('school-admin.hr.onboardings.tasks.store');
    Route::post('/workspace/modules/hr/onboarding-tasks/{task}/complete', [HrController::class, 'completeOnboardingTask'])
        ->whereNumber('task')->middleware('permission:hr.update')->name('school-admin.hr.onboarding-tasks.complete');

    Route::post('/workspace/modules/hr/offboardings', [HrController::class, 'storeOffboarding'])
        ->middleware('permission:hr.create')->name('school-admin.hr.offboardings.store');
    Route::patch('/workspace/modules/hr/offboardings/{offboarding}', [HrController::class, 'updateOffboarding'])
        ->whereNumber('offboarding')->middleware('permission:hr.update')->name('school-admin.hr.offboardings.update');
    Route::post('/workspace/modules/hr/offboardings/{offboarding}/approve', [HrController::class, 'approveOffboarding'])
        ->whereNumber('offboarding')->middleware('permission:hr.update')->name('school-admin.hr.offboardings.approve');
    Route::post('/workspace/modules/hr/offboardings/{offboarding}/complete', [HrController::class, 'completeOffboarding'])
        ->whereNumber('offboarding')->middleware('permission:hr.update')->name('school-admin.hr.offboardings.complete');
    Route::post('/workspace/modules/hr/offboardings/{offboarding}/cancel', [HrController::class, 'cancelOffboarding'])
        ->whereNumber('offboarding')->middleware('permission:hr.update')->name('school-admin.hr.offboardings.cancel');

    Route::post('/workspace/modules/hr/leaves', [HrController::class, 'storeLeave'])
        ->middleware('permission:hr.create')->name('school-admin.hr.leaves.store');
    Route::post('/workspace/modules/hr/leaves/{leave}/review', [HrController::class, 'reviewLeave'])
        ->whereNumber('leave')->middleware('permission:hr.update')->name('school-admin.hr.leaves.review');
});
