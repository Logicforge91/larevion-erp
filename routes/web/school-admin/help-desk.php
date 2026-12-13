<?php

use App\Http\Controllers\HelpDeskController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,super_admin,principal', 'subscription.module', 'module.permission:help-desk'])->group(function (): void {
    Route::post('/workspace/modules/help-desk/tickets', [HelpDeskController::class, 'storeTicket'])
        ->middleware('permission:help-desk.create')->name('school-admin.help-desk.tickets.store');
    Route::patch('/workspace/modules/help-desk/tickets/{ticket}', [HelpDeskController::class, 'updateTicket'])
        ->whereNumber('ticket')->middleware('permission:help-desk.update')->name('school-admin.help-desk.tickets.update');
    Route::post('/workspace/modules/help-desk/tickets/{ticket}/assign', [HelpDeskController::class, 'assignTicket'])
        ->whereNumber('ticket')->middleware('permission:help-desk.update')->name('school-admin.help-desk.tickets.assign');
    Route::post('/workspace/modules/help-desk/tickets/{ticket}/status', [HelpDeskController::class, 'transitionTicket'])
        ->whereNumber('ticket')->middleware('permission:help-desk.update')->name('school-admin.help-desk.tickets.status');
    Route::delete('/workspace/modules/help-desk/tickets/{ticket}', [HelpDeskController::class, 'destroyTicket'])
        ->whereNumber('ticket')->middleware('permission:help-desk.delete')->name('school-admin.help-desk.tickets.destroy');

    Route::post('/workspace/modules/help-desk/tickets/{ticket}/replies', [HelpDeskController::class, 'storeReply'])
        ->whereNumber('ticket')->middleware('permission:help-desk.update')->name('school-admin.help-desk.replies.store');

    Route::post('/workspace/modules/help-desk/tickets/{ticket}/attachments', [HelpDeskController::class, 'storeAttachment'])
        ->whereNumber('ticket')->middleware('permission:help-desk.update')->name('school-admin.help-desk.attachments.store');
});
