<?php

use App\Http\Controllers\FrontOfficeController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,super_admin,principal,accountant,hr', 'subscription.module', 'module.permission:front-office'])->group(function (): void {
    Route::post('/front-office/enquiries', [FrontOfficeController::class, 'storeEnquiry'])
        ->middleware('permission')->name('school-admin.front-office.enquiries.store');
    Route::patch('/front-office/enquiries/{enquiry}', [FrontOfficeController::class, 'updateEnquiry'])
        ->whereNumber('enquiry')->middleware('permission')->name('school-admin.front-office.enquiries.update');
    Route::post('/front-office/enquiries/{enquiry}/status', [FrontOfficeController::class, 'updateEnquiryStatus'])
        ->whereNumber('enquiry')->middleware('permission')->name('school-admin.front-office.enquiries.status');

    Route::post('/front-office/visitor-passes', [FrontOfficeController::class, 'storeVisitorPass'])
        ->middleware('permission')->name('school-admin.front-office.visitor-passes.store');
    Route::patch('/front-office/visitor-passes/{pass}', [FrontOfficeController::class, 'updateVisitorPass'])
        ->whereNumber('pass')->middleware('permission')->name('school-admin.front-office.visitor-passes.update');
    Route::post('/front-office/visitor-passes/{pass}/check-in', [FrontOfficeController::class, 'checkInVisitor'])
        ->whereNumber('pass')->middleware('permission')->name('school-admin.front-office.visitor-passes.check-in');
    Route::post('/front-office/visitor-passes/{pass}/check-out', [FrontOfficeController::class, 'checkOutVisitor'])
        ->whereNumber('pass')->middleware('permission')->name('school-admin.front-office.visitor-passes.check-out');
    Route::post('/front-office/visitor-passes/{pass}/cancel', [FrontOfficeController::class, 'cancelVisitorPass'])
        ->whereNumber('pass')->middleware('permission')->name('school-admin.front-office.visitor-passes.cancel');

    Route::post('/front-office/appointments', [FrontOfficeController::class, 'storeAppointment'])
        ->middleware('permission')->name('school-admin.front-office.appointments.store');
    Route::patch('/front-office/appointments/{appointment}', [FrontOfficeController::class, 'updateAppointment'])
        ->whereNumber('appointment')->middleware('permission')->name('school-admin.front-office.appointments.update');
    Route::post('/front-office/appointments/{appointment}/status', [FrontOfficeController::class, 'updateAppointmentStatus'])
        ->whereNumber('appointment')->middleware('permission')->name('school-admin.front-office.appointments.status');

    Route::post('/front-office/complaints', [FrontOfficeController::class, 'storeComplaint'])
        ->middleware('permission')->name('school-admin.front-office.complaints.store');
    Route::post('/front-office/complaints/{complaint}/assign', [FrontOfficeController::class, 'assignComplaint'])
        ->whereNumber('complaint')->middleware('permission')->name('school-admin.front-office.complaints.assign');
    Route::post('/front-office/complaints/{complaint}/status', [FrontOfficeController::class, 'updateComplaintStatus'])
        ->whereNumber('complaint')->middleware('permission')->name('school-admin.front-office.complaints.status');
    Route::post('/front-office/complaints/{complaint}/resolve', [FrontOfficeController::class, 'resolveComplaint'])
        ->whereNumber('complaint')->middleware('permission')->name('school-admin.front-office.complaints.resolve');

    Route::post('/front-office/correspondence', [FrontOfficeController::class, 'storeCorrespondence'])
        ->middleware('permission')->name('school-admin.front-office.correspondence.store');
    Route::patch('/front-office/correspondence/{record}', [FrontOfficeController::class, 'updateCorrespondence'])
        ->whereNumber('record')->middleware('permission')->name('school-admin.front-office.correspondence.update');

    Route::post('/front-office/pickup-requests', [FrontOfficeController::class, 'storePickupRequest'])
        ->middleware('permission')->name('school-admin.front-office.pickup-requests.store');
    Route::post('/front-office/pickup-requests/{pickup}/review', [FrontOfficeController::class, 'reviewPickupRequest'])
        ->whereNumber('pickup')->middleware('permission')->name('school-admin.front-office.pickup-requests.review');
    Route::post('/front-office/pickup-requests/{pickup}/complete', [FrontOfficeController::class, 'completePickupRequest'])
        ->whereNumber('pickup')->middleware('permission')->name('school-admin.front-office.pickup-requests.complete');
});
