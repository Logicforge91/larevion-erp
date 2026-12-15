<?php

use App\Http\Controllers\LibraryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,librarian,transport_manager,super_admin,principal,accountant,hr', 'subscription.module', 'module.permission:library'])->group(function (): void {
    Route::post('/library/books', [LibraryController::class, 'storeBook'])
        ->middleware('permission')->name('school-admin.library.books.store');
    Route::patch('/library/books/{book}', [LibraryController::class, 'updateBook'])
        ->whereNumber('book')->middleware('permission')->name('school-admin.library.books.update');
    Route::delete('/library/books/{book}', [LibraryController::class, 'destroyBook'])
        ->whereNumber('book')->middleware('permission')->name('school-admin.library.books.destroy');

    Route::post('/library/books/{book}/copies', [LibraryController::class, 'storeCopy'])
        ->whereNumber('book')->middleware('permission')->name('school-admin.library.copies.store');
    Route::patch('/library/copies/{copy}', [LibraryController::class, 'updateCopy'])
        ->whereNumber('copy')->middleware('permission')->name('school-admin.library.copies.update');
    Route::post('/library/copies/{copy}/verify', [LibraryController::class, 'verifyCopy'])
        ->whereNumber('copy')->middleware('permission')->name('school-admin.library.copies.verify');

    Route::post('/library/loans/issue', [LibraryController::class, 'issueBook'])
        ->middleware('permission')->name('school-admin.library.loans.issue');
    Route::post('/library/loans/{loan}/return', [LibraryController::class, 'returnBook'])
        ->whereNumber('loan')->middleware('permission')->name('school-admin.library.loans.return');
    Route::post('/library/loans/{loan}/renew', [LibraryController::class, 'renewLoan'])
        ->whereNumber('loan')->middleware('permission')->name('school-admin.library.loans.renew');
    Route::post('/library/loans/{loan}/fine-payment', [LibraryController::class, 'payFine'])
        ->whereNumber('loan')->middleware('permission')->name('school-admin.library.loans.fine-payment');
    Route::post('/library/loans/{loan}/waive-fine', [LibraryController::class, 'waiveFine'])
        ->whereNumber('loan')->middleware('permission')->name('school-admin.library.loans.waive-fine');

    Route::post('/library/reservations', [LibraryController::class, 'storeReservation'])
        ->middleware('permission')->name('school-admin.library.reservations.store');
    Route::post('/library/reservations/{reservation}/fulfil', [LibraryController::class, 'fulfilReservation'])
        ->whereNumber('reservation')->middleware('permission')->name('school-admin.library.reservations.fulfil');
    Route::post('/library/reservations/{reservation}/cancel', [LibraryController::class, 'cancelReservation'])
        ->whereNumber('reservation')->middleware('permission')->name('school-admin.library.reservations.cancel');
});
