<?php

use App\Http\Controllers\HostelController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal', 'subscription.module', 'module.permission:hostel'])->group(function (): void {
    Route::post('/workspace/modules/hostel/hostels', [HostelController::class, 'storeHostel'])
        ->middleware('permission:hostel.create')->name('school-admin.hostel.hostels.store');
    Route::patch('/workspace/modules/hostel/hostels/{hostel}', [HostelController::class, 'updateHostel'])
        ->whereNumber('hostel')->middleware('permission:hostel.update')->name('school-admin.hostel.hostels.update');

    Route::post('/workspace/modules/hostel/rooms', [HostelController::class, 'storeRoom'])
        ->middleware('permission:hostel.create')->name('school-admin.hostel.rooms.store');
    Route::patch('/workspace/modules/hostel/rooms/{room}', [HostelController::class, 'updateRoom'])
        ->whereNumber('room')->middleware('permission:hostel.update')->name('school-admin.hostel.rooms.update');

    Route::post('/workspace/modules/hostel/allocations', [HostelController::class, 'storeAllocation'])
        ->middleware('permission:hostel.create')->name('school-admin.hostel.allocations.store');
    Route::post('/workspace/modules/hostel/allocations/{allocation}/transfer', [HostelController::class, 'transferAllocation'])
        ->whereNumber('allocation')->middleware('permission:hostel.update')->name('school-admin.hostel.allocations.transfer');
    Route::post('/workspace/modules/hostel/allocations/{allocation}/checkout', [HostelController::class, 'checkoutAllocation'])
        ->whereNumber('allocation')->middleware('permission:hostel.update')->name('school-admin.hostel.allocations.checkout');

    Route::post('/workspace/modules/hostel/attendance', [HostelController::class, 'markAttendance'])
        ->middleware('permission:hostel.create')->name('school-admin.hostel.attendance.store');

    Route::post('/workspace/modules/hostel/mess-menus', [HostelController::class, 'storeMessMenu'])
        ->middleware('permission:hostel.create')->name('school-admin.hostel.mess-menus.store');
    Route::patch('/workspace/modules/hostel/mess-menus/{menu}', [HostelController::class, 'updateMessMenu'])
        ->whereNumber('menu')->middleware('permission:hostel.update')->name('school-admin.hostel.mess-menus.update');

    Route::post('/workspace/modules/hostel/complaints', [HostelController::class, 'storeComplaint'])
        ->middleware('permission:hostel.create')->name('school-admin.hostel.complaints.store');
    Route::post('/workspace/modules/hostel/complaints/{complaint}/resolve', [HostelController::class, 'resolveComplaint'])
        ->whereNumber('complaint')->middleware('permission:hostel.update')->name('school-admin.hostel.complaints.resolve');
    Route::patch('/workspace/modules/hostel/complaints/{complaint}', [HostelController::class, 'updateComplaintStatus'])
        ->whereNumber('complaint')->middleware('permission:hostel.update')->name('school-admin.hostel.complaints.update');

    Route::post('/workspace/modules/hostel/leave-requests', [HostelController::class, 'storeLeaveRequest'])
        ->middleware('permission:hostel.create')->name('school-admin.hostel.leave-requests.store');
    Route::post('/workspace/modules/hostel/leave-requests/{leaveRequest}/approve', [HostelController::class, 'approveLeaveRequest'])
        ->whereNumber('leaveRequest')->middleware('permission:hostel.update')->name('school-admin.hostel.leave-requests.approve');
    Route::post('/workspace/modules/hostel/leave-requests/{leaveRequest}/reject', [HostelController::class, 'rejectLeaveRequest'])
        ->whereNumber('leaveRequest')->middleware('permission:hostel.update')->name('school-admin.hostel.leave-requests.reject');
});
