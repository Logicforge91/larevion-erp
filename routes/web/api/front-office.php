<?php

use App\Http\Controllers\Api\V1\FrontOfficeManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/front-office')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member', 'permission'])->group(function (): void {
    Route::get('/dashboard', [FrontOfficeManagementController::class, 'dashboard']);

    Route::get('/enquiries', [FrontOfficeManagementController::class, 'enquiries']);
    Route::post('/enquiries', [FrontOfficeManagementController::class, 'storeEnquiry']);
    Route::patch('/enquiries/{id}', [FrontOfficeManagementController::class, 'updateEnquiry'])->whereNumber('id');
    Route::post('/enquiries/{id}/status', [FrontOfficeManagementController::class, 'updateEnquiryStatus'])->whereNumber('id');

    Route::get('/visitor-passes', [FrontOfficeManagementController::class, 'visitorPasses']);
    Route::post('/visitor-passes', [FrontOfficeManagementController::class, 'storeVisitorPass']);
    Route::patch('/visitor-passes/{id}', [FrontOfficeManagementController::class, 'updateVisitorPass'])->whereNumber('id');
    Route::post('/visitor-passes/{id}/check-in', [FrontOfficeManagementController::class, 'checkInVisitor'])->whereNumber('id');
    Route::post('/visitor-passes/{id}/check-out', [FrontOfficeManagementController::class, 'checkOutVisitor'])->whereNumber('id');
    Route::post('/visitor-passes/{id}/cancel', [FrontOfficeManagementController::class, 'cancelVisitorPass'])->whereNumber('id');

    Route::get('/appointments', [FrontOfficeManagementController::class, 'appointments']);
    Route::post('/appointments', [FrontOfficeManagementController::class, 'storeAppointment']);
    Route::patch('/appointments/{id}', [FrontOfficeManagementController::class, 'updateAppointment'])->whereNumber('id');
    Route::post('/appointments/{id}/status', [FrontOfficeManagementController::class, 'updateAppointmentStatus'])->whereNumber('id');

    Route::get('/complaints', [FrontOfficeManagementController::class, 'complaints']);
    Route::post('/complaints', [FrontOfficeManagementController::class, 'storeComplaint']);
    Route::post('/complaints/{id}/assign', [FrontOfficeManagementController::class, 'assignComplaint'])->whereNumber('id');
    Route::post('/complaints/{id}/status', [FrontOfficeManagementController::class, 'updateComplaintStatus'])->whereNumber('id');
    Route::post('/complaints/{id}/resolve', [FrontOfficeManagementController::class, 'resolveComplaint'])->whereNumber('id');

    Route::get('/correspondence', [FrontOfficeManagementController::class, 'correspondence']);
    Route::post('/correspondence', [FrontOfficeManagementController::class, 'storeCorrespondence']);
    Route::patch('/correspondence/{id}', [FrontOfficeManagementController::class, 'updateCorrespondence'])->whereNumber('id');

    Route::get('/pickup-requests', [FrontOfficeManagementController::class, 'pickupRequests']);
    Route::post('/pickup-requests', [FrontOfficeManagementController::class, 'storePickupRequest']);
    Route::post('/pickup-requests/{id}/review', [FrontOfficeManagementController::class, 'reviewPickupRequest'])->whereNumber('id');
    Route::post('/pickup-requests/{id}/complete', [FrontOfficeManagementController::class, 'completePickupRequest'])->whereNumber('id');
});
