<?php

use App\Http\Controllers\HostelController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal', 'subscription.module', 'module.permission:hostel'])->group(function (): void {
    Route::post('/hostel/hostels', [HostelController::class, 'storeHostel'])
        ->middleware('permission')->name('school-admin.hostel.hostels.store');
    Route::patch('/hostel/hostels/{hostel}', [HostelController::class, 'updateHostel'])
        ->whereNumber('hostel')->middleware('permission')->name('school-admin.hostel.hostels.update');

    Route::post('/hostel/rooms', [HostelController::class, 'storeRoom'])
        ->middleware('permission')->name('school-admin.hostel.rooms.store');
    Route::patch('/hostel/rooms/{room}', [HostelController::class, 'updateRoom'])
        ->whereNumber('room')->middleware('permission')->name('school-admin.hostel.rooms.update');

    Route::post('/hostel/allocations', [HostelController::class, 'storeAllocation'])
        ->middleware('permission')->name('school-admin.hostel.allocations.store');
    Route::post('/hostel/allocations/{allocation}/transfer', [HostelController::class, 'transferAllocation'])
        ->whereNumber('allocation')->middleware('permission')->name('school-admin.hostel.allocations.transfer');
    Route::post('/hostel/allocations/{allocation}/checkout', [HostelController::class, 'checkoutAllocation'])
        ->whereNumber('allocation')->middleware('permission')->name('school-admin.hostel.allocations.checkout');

    Route::post('/hostel/attendance', [HostelController::class, 'markAttendance'])
        ->middleware('permission')->name('school-admin.hostel.attendance.store');

    Route::post('/hostel/mess-menus', [HostelController::class, 'storeMessMenu'])
        ->middleware('permission')->name('school-admin.hostel.mess-menus.store');
    Route::patch('/hostel/mess-menus/{menu}', [HostelController::class, 'updateMessMenu'])
        ->whereNumber('menu')->middleware('permission')->name('school-admin.hostel.mess-menus.update');

    Route::post('/hostel/complaints', [HostelController::class, 'storeComplaint'])
        ->middleware('permission')->name('school-admin.hostel.complaints.store');
    Route::post('/hostel/complaints/{complaint}/resolve', [HostelController::class, 'resolveComplaint'])
        ->whereNumber('complaint')->middleware('permission')->name('school-admin.hostel.complaints.resolve');
    Route::patch('/hostel/complaints/{complaint}', [HostelController::class, 'updateComplaintStatus'])
        ->whereNumber('complaint')->middleware('permission')->name('school-admin.hostel.complaints.update');

    Route::post('/hostel/leave-requests', [HostelController::class, 'storeLeaveRequest'])
        ->middleware('permission')->name('school-admin.hostel.leave-requests.store');
    Route::post('/hostel/leave-requests/{leaveRequest}/approve', [HostelController::class, 'approveLeaveRequest'])
        ->whereNumber('leaveRequest')->middleware('permission')->name('school-admin.hostel.leave-requests.approve');
    Route::post('/hostel/leave-requests/{leaveRequest}/reject', [HostelController::class, 'rejectLeaveRequest'])
        ->whereNumber('leaveRequest')->middleware('permission')->name('school-admin.hostel.leave-requests.reject');
});
