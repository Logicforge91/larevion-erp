<?php

use App\Http\Controllers\Api\V1\FrontOfficeManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/front-office')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [FrontOfficeManagementController::class, 'dashboard'])->middleware('permission:front-office.view');

    Route::get('/enquiries', [FrontOfficeManagementController::class, 'enquiries'])->middleware('permission:front-office.view');
    Route::post('/enquiries', [FrontOfficeManagementController::class, 'storeEnquiry'])->middleware('permission:front-office.create');
    Route::patch('/enquiries/{id}', [FrontOfficeManagementController::class, 'updateEnquiry'])->whereNumber('id')->middleware('permission:front-office.update');
    Route::post('/enquiries/{id}/status', [FrontOfficeManagementController::class, 'updateEnquiryStatus'])->whereNumber('id')->middleware('permission:front-office.update');

    Route::get('/visitor-passes', [FrontOfficeManagementController::class, 'visitorPasses'])->middleware('permission:front-office.view');
    Route::post('/visitor-passes', [FrontOfficeManagementController::class, 'storeVisitorPass'])->middleware('permission:front-office.create');
    Route::patch('/visitor-passes/{id}', [FrontOfficeManagementController::class, 'updateVisitorPass'])->whereNumber('id')->middleware('permission:front-office.update');
    Route::post('/visitor-passes/{id}/check-in', [FrontOfficeManagementController::class, 'checkInVisitor'])->whereNumber('id')->middleware('permission:front-office.update');
    Route::post('/visitor-passes/{id}/check-out', [FrontOfficeManagementController::class, 'checkOutVisitor'])->whereNumber('id')->middleware('permission:front-office.update');
    Route::post('/visitor-passes/{id}/cancel', [FrontOfficeManagementController::class, 'cancelVisitorPass'])->whereNumber('id')->middleware('permission:front-office.update');

    Route::get('/appointments', [FrontOfficeManagementController::class, 'appointments'])->middleware('permission:front-office.view');
    Route::post('/appointments', [FrontOfficeManagementController::class, 'storeAppointment'])->middleware('permission:front-office.create');
    Route::patch('/appointments/{id}', [FrontOfficeManagementController::class, 'updateAppointment'])->whereNumber('id')->middleware('permission:front-office.update');
    Route::post('/appointments/{id}/status', [FrontOfficeManagementController::class, 'updateAppointmentStatus'])->whereNumber('id')->middleware('permission:front-office.update');

    Route::get('/complaints', [FrontOfficeManagementController::class, 'complaints'])->middleware('permission:front-office.view');
    Route::post('/complaints', [FrontOfficeManagementController::class, 'storeComplaint'])->middleware('permission:front-office.create');
    Route::post('/complaints/{id}/assign', [FrontOfficeManagementController::class, 'assignComplaint'])->whereNumber('id')->middleware('permission:front-office.update');
    Route::post('/complaints/{id}/status', [FrontOfficeManagementController::class, 'updateComplaintStatus'])->whereNumber('id')->middleware('permission:front-office.update');
    Route::post('/complaints/{id}/resolve', [FrontOfficeManagementController::class, 'resolveComplaint'])->whereNumber('id')->middleware('permission:front-office.update');

    Route::get('/correspondence', [FrontOfficeManagementController::class, 'correspondence'])->middleware('permission:front-office.view');
    Route::post('/correspondence', [FrontOfficeManagementController::class, 'storeCorrespondence'])->middleware('permission:front-office.create');
    Route::patch('/correspondence/{id}', [FrontOfficeManagementController::class, 'updateCorrespondence'])->whereNumber('id')->middleware('permission:front-office.update');

    Route::get('/pickup-requests', [FrontOfficeManagementController::class, 'pickupRequests'])->middleware('permission:front-office.view');
    Route::post('/pickup-requests', [FrontOfficeManagementController::class, 'storePickupRequest'])->middleware('permission:front-office.create');
    Route::post('/pickup-requests/{id}/review', [FrontOfficeManagementController::class, 'reviewPickupRequest'])->whereNumber('id')->middleware('permission:front-office.update');
    Route::post('/pickup-requests/{id}/complete', [FrontOfficeManagementController::class, 'completePickupRequest'])->whereNumber('id')->middleware('permission:front-office.update');
});
