<?php

use App\Http\Controllers\Api\V1\LibraryManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/library')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [LibraryManagementController::class, 'dashboard'])->middleware('permission:library.view');

    Route::get('/books', [LibraryManagementController::class, 'books'])->middleware('permission:library.view');
    Route::post('/books', [LibraryManagementController::class, 'storeBook'])->middleware('permission:library.create');
    Route::get('/books/{id}', [LibraryManagementController::class, 'showBook'])->whereNumber('id')->middleware('permission:library.view');
    Route::patch('/books/{id}', [LibraryManagementController::class, 'updateBook'])->whereNumber('id')->middleware('permission:library.update');
    Route::delete('/books/{id}', [LibraryManagementController::class, 'destroyBook'])->whereNumber('id')->middleware('permission:library.delete');

    Route::get('/books/{id}/copies', [LibraryManagementController::class, 'copies'])->whereNumber('id')->middleware('permission:library.view');
    Route::post('/books/{id}/copies', [LibraryManagementController::class, 'storeCopy'])->whereNumber('id')->middleware('permission:library.create');
    Route::patch('/copies/{id}', [LibraryManagementController::class, 'updateCopy'])->whereNumber('id')->middleware('permission:library.update');
    Route::post('/copies/{id}/verify', [LibraryManagementController::class, 'verifyCopy'])->whereNumber('id')->middleware('permission:library.update');

    Route::get('/loans', [LibraryManagementController::class, 'loans'])->middleware('permission:library.view');
    Route::post('/loans/issue', [LibraryManagementController::class, 'issue'])->middleware('permission:library.create');
    Route::post('/loans/{id}/return', [LibraryManagementController::class, 'returnLoan'])->whereNumber('id')->middleware('permission:library.update');
    Route::post('/loans/{id}/renew', [LibraryManagementController::class, 'renewLoan'])->whereNumber('id')->middleware('permission:library.update');
    Route::post('/loans/{id}/fine-payment', [LibraryManagementController::class, 'payFine'])->whereNumber('id')->middleware('permission:library.update');
    Route::post('/loans/{id}/waive-fine', [LibraryManagementController::class, 'waiveFine'])->whereNumber('id')->middleware('permission:library.update');

    Route::get('/reservations', [LibraryManagementController::class, 'reservations'])->middleware('permission:library.view');
    Route::post('/reservations', [LibraryManagementController::class, 'storeReservation'])->middleware('permission:library.create');
    Route::post('/reservations/{id}/fulfil', [LibraryManagementController::class, 'fulfilReservation'])->whereNumber('id')->middleware('permission:library.update');
    Route::post('/reservations/{id}/cancel', [LibraryManagementController::class, 'cancelReservation'])->whereNumber('id')->middleware('permission:library.update');
});
