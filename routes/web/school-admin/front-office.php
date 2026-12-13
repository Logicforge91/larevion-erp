<?php

use App\Http\Controllers\FrontOfficeController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,super_admin,principal,accountant,hr', 'subscription.module', 'module.permission:front-office'])->group(function (): void {
    Route::post('/workspace/modules/front-office/enquiries', [FrontOfficeController::class, 'storeEnquiry'])
        ->middleware('permission:front-office.create')->name('school-admin.front-office.enquiries.store');
    Route::patch('/workspace/modules/front-office/enquiries/{enquiry}', [FrontOfficeController::class, 'updateEnquiry'])
        ->whereNumber('enquiry')->middleware('permission:front-office.update')->name('school-admin.front-office.enquiries.update');
    Route::post('/workspace/modules/front-office/enquiries/{enquiry}/status', [FrontOfficeController::class, 'updateEnquiryStatus'])
        ->whereNumber('enquiry')->middleware('permission:front-office.update')->name('school-admin.front-office.enquiries.status');

    Route::post('/workspace/modules/front-office/visitor-passes', [FrontOfficeController::class, 'storeVisitorPass'])
        ->middleware('permission:front-office.create')->name('school-admin.front-office.visitor-passes.store');
    Route::patch('/workspace/modules/front-office/visitor-passes/{pass}', [FrontOfficeController::class, 'updateVisitorPass'])
        ->whereNumber('pass')->middleware('permission:front-office.update')->name('school-admin.front-office.visitor-passes.update');
    Route::post('/workspace/modules/front-office/visitor-passes/{pass}/check-in', [FrontOfficeController::class, 'checkInVisitor'])
        ->whereNumber('pass')->middleware('permission:front-office.update')->name('school-admin.front-office.visitor-passes.check-in');
    Route::post('/workspace/modules/front-office/visitor-passes/{pass}/check-out', [FrontOfficeController::class, 'checkOutVisitor'])
        ->whereNumber('pass')->middleware('permission:front-office.update')->name('school-admin.front-office.visitor-passes.check-out');
    Route::post('/workspace/modules/front-office/visitor-passes/{pass}/cancel', [FrontOfficeController::class, 'cancelVisitorPass'])
        ->whereNumber('pass')->middleware('permission:front-office.update')->name('school-admin.front-office.visitor-passes.cancel');

    Route::post('/workspace/modules/front-office/appointments', [FrontOfficeController::class, 'storeAppointment'])
        ->middleware('permission:front-office.create')->name('school-admin.front-office.appointments.store');
    Route::patch('/workspace/modules/front-office/appointments/{appointment}', [FrontOfficeController::class, 'updateAppointment'])
        ->whereNumber('appointment')->middleware('permission:front-office.update')->name('school-admin.front-office.appointments.update');
    Route::post('/workspace/modules/front-office/appointments/{appointment}/status', [FrontOfficeController::class, 'updateAppointmentStatus'])
        ->whereNumber('appointment')->middleware('permission:front-office.update')->name('school-admin.front-office.appointments.status');

    Route::post('/workspace/modules/front-office/complaints', [FrontOfficeController::class, 'storeComplaint'])
        ->middleware('permission:front-office.create')->name('school-admin.front-office.complaints.store');
    Route::post('/workspace/modules/front-office/complaints/{complaint}/assign', [FrontOfficeController::class, 'assignComplaint'])
        ->whereNumber('complaint')->middleware('permission:front-office.update')->name('school-admin.front-office.complaints.assign');
    Route::post('/workspace/modules/front-office/complaints/{complaint}/status', [FrontOfficeController::class, 'updateComplaintStatus'])
        ->whereNumber('complaint')->middleware('permission:front-office.update')->name('school-admin.front-office.complaints.status');
    Route::post('/workspace/modules/front-office/complaints/{complaint}/resolve', [FrontOfficeController::class, 'resolveComplaint'])
        ->whereNumber('complaint')->middleware('permission:front-office.update')->name('school-admin.front-office.complaints.resolve');

    Route::post('/workspace/modules/front-office/correspondence', [FrontOfficeController::class, 'storeCorrespondence'])
        ->middleware('permission:front-office.create')->name('school-admin.front-office.correspondence.store');
    Route::patch('/workspace/modules/front-office/correspondence/{record}', [FrontOfficeController::class, 'updateCorrespondence'])
        ->whereNumber('record')->middleware('permission:front-office.update')->name('school-admin.front-office.correspondence.update');

    Route::post('/workspace/modules/front-office/pickup-requests', [FrontOfficeController::class, 'storePickupRequest'])
        ->middleware('permission:front-office.create')->name('school-admin.front-office.pickup-requests.store');
    Route::post('/workspace/modules/front-office/pickup-requests/{pickup}/review', [FrontOfficeController::class, 'reviewPickupRequest'])
        ->whereNumber('pickup')->middleware('permission:front-office.update')->name('school-admin.front-office.pickup-requests.review');
    Route::post('/workspace/modules/front-office/pickup-requests/{pickup}/complete', [FrontOfficeController::class, 'completePickupRequest'])
        ->whereNumber('pickup')->middleware('permission:front-office.update')->name('school-admin.front-office.pickup-requests.complete');
});
