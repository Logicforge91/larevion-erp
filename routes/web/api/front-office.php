<?php

use App\Http\Controllers\Api\V1\FrontOfficeManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/front-office')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [FrontOfficeManagementController::class, 'dashboard'])->middleware('permission');

    Route::get('/enquiries', [FrontOfficeManagementController::class, 'enquiries'])->middleware('permission');
    Route::post('/enquiries', [FrontOfficeManagementController::class, 'storeEnquiry'])->middleware('permission');
    Route::patch('/enquiries/{id}', [FrontOfficeManagementController::class, 'updateEnquiry'])->whereNumber('id')->middleware('permission');
    Route::post('/enquiries/{id}/status', [FrontOfficeManagementController::class, 'updateEnquiryStatus'])->whereNumber('id')->middleware('permission');

    Route::get('/visitor-passes', [FrontOfficeManagementController::class, 'visitorPasses'])->middleware('permission');
    Route::post('/visitor-passes', [FrontOfficeManagementController::class, 'storeVisitorPass'])->middleware('permission');
    Route::patch('/visitor-passes/{id}', [FrontOfficeManagementController::class, 'updateVisitorPass'])->whereNumber('id')->middleware('permission');
    Route::post('/visitor-passes/{id}/check-in', [FrontOfficeManagementController::class, 'checkInVisitor'])->whereNumber('id')->middleware('permission');
    Route::post('/visitor-passes/{id}/check-out', [FrontOfficeManagementController::class, 'checkOutVisitor'])->whereNumber('id')->middleware('permission');
    Route::post('/visitor-passes/{id}/cancel', [FrontOfficeManagementController::class, 'cancelVisitorPass'])->whereNumber('id')->middleware('permission');

    Route::get('/appointments', [FrontOfficeManagementController::class, 'appointments'])->middleware('permission');
    Route::post('/appointments', [FrontOfficeManagementController::class, 'storeAppointment'])->middleware('permission');
    Route::patch('/appointments/{id}', [FrontOfficeManagementController::class, 'updateAppointment'])->whereNumber('id')->middleware('permission');
    Route::post('/appointments/{id}/status', [FrontOfficeManagementController::class, 'updateAppointmentStatus'])->whereNumber('id')->middleware('permission');

    Route::get('/complaints', [FrontOfficeManagementController::class, 'complaints'])->middleware('permission');
    Route::post('/complaints', [FrontOfficeManagementController::class, 'storeComplaint'])->middleware('permission');
    Route::post('/complaints/{id}/assign', [FrontOfficeManagementController::class, 'assignComplaint'])->whereNumber('id')->middleware('permission');
    Route::post('/complaints/{id}/status', [FrontOfficeManagementController::class, 'updateComplaintStatus'])->whereNumber('id')->middleware('permission');
    Route::post('/complaints/{id}/resolve', [FrontOfficeManagementController::class, 'resolveComplaint'])->whereNumber('id')->middleware('permission');

    Route::get('/correspondence', [FrontOfficeManagementController::class, 'correspondence'])->middleware('permission');
    Route::post('/correspondence', [FrontOfficeManagementController::class, 'storeCorrespondence'])->middleware('permission');
    Route::patch('/correspondence/{id}', [FrontOfficeManagementController::class, 'updateCorrespondence'])->whereNumber('id')->middleware('permission');

    Route::get('/pickup-requests', [FrontOfficeManagementController::class, 'pickupRequests'])->middleware('permission');
    Route::post('/pickup-requests', [FrontOfficeManagementController::class, 'storePickupRequest'])->middleware('permission');
    Route::post('/pickup-requests/{id}/review', [FrontOfficeManagementController::class, 'reviewPickupRequest'])->whereNumber('id')->middleware('permission');
    Route::post('/pickup-requests/{id}/complete', [FrontOfficeManagementController::class, 'completePickupRequest'])->whereNumber('id')->middleware('permission');
});
