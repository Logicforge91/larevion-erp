<?php

use App\Http\Controllers\LibraryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,librarian,transport_manager,super_admin,principal,accountant,hr', 'subscription.module', 'module.permission:library'])->group(function (): void {
    Route::post('/workspace/modules/library/books', [LibraryController::class, 'storeBook'])
        ->middleware('permission:library.create')->name('school-admin.library.books.store');
    Route::patch('/workspace/modules/library/books/{book}', [LibraryController::class, 'updateBook'])
        ->whereNumber('book')->middleware('permission:library.update')->name('school-admin.library.books.update');
    Route::delete('/workspace/modules/library/books/{book}', [LibraryController::class, 'destroyBook'])
        ->whereNumber('book')->middleware('permission:library.delete')->name('school-admin.library.books.destroy');

    Route::post('/workspace/modules/library/books/{book}/copies', [LibraryController::class, 'storeCopy'])
        ->whereNumber('book')->middleware('permission:library.create')->name('school-admin.library.copies.store');
    Route::patch('/workspace/modules/library/copies/{copy}', [LibraryController::class, 'updateCopy'])
        ->whereNumber('copy')->middleware('permission:library.update')->name('school-admin.library.copies.update');
    Route::post('/workspace/modules/library/copies/{copy}/verify', [LibraryController::class, 'verifyCopy'])
        ->whereNumber('copy')->middleware('permission:library.update')->name('school-admin.library.copies.verify');

    Route::post('/workspace/modules/library/loans/issue', [LibraryController::class, 'issueBook'])
        ->middleware('permission:library.create')->name('school-admin.library.loans.issue');
    Route::post('/workspace/modules/library/loans/{loan}/return', [LibraryController::class, 'returnBook'])
        ->whereNumber('loan')->middleware('permission:library.update')->name('school-admin.library.loans.return');
    Route::post('/workspace/modules/library/loans/{loan}/renew', [LibraryController::class, 'renewLoan'])
        ->whereNumber('loan')->middleware('permission:library.update')->name('school-admin.library.loans.renew');
    Route::post('/workspace/modules/library/loans/{loan}/fine-payment', [LibraryController::class, 'payFine'])
        ->whereNumber('loan')->middleware('permission:library.update')->name('school-admin.library.loans.fine-payment');
    Route::post('/workspace/modules/library/loans/{loan}/waive-fine', [LibraryController::class, 'waiveFine'])
        ->whereNumber('loan')->middleware('permission:library.update')->name('school-admin.library.loans.waive-fine');

    Route::post('/workspace/modules/library/reservations', [LibraryController::class, 'storeReservation'])
        ->middleware('permission:library.create')->name('school-admin.library.reservations.store');
    Route::post('/workspace/modules/library/reservations/{reservation}/fulfil', [LibraryController::class, 'fulfilReservation'])
        ->whereNumber('reservation')->middleware('permission:library.update')->name('school-admin.library.reservations.fulfil');
    Route::post('/workspace/modules/library/reservations/{reservation}/cancel', [LibraryController::class, 'cancelReservation'])
        ->whereNumber('reservation')->middleware('permission:library.update')->name('school-admin.library.reservations.cancel');
});
