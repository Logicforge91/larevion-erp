<?php

use App\Http\Controllers\Api\V1\LibraryManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/library')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member', 'permission'])->group(function (): void {
    Route::get('/dashboard', [LibraryManagementController::class, 'dashboard']);

    Route::get('/books', [LibraryManagementController::class, 'books']);
    Route::post('/books', [LibraryManagementController::class, 'storeBook']);
    Route::get('/books/{id}', [LibraryManagementController::class, 'showBook'])->whereNumber('id');
    Route::patch('/books/{id}', [LibraryManagementController::class, 'updateBook'])->whereNumber('id');
    Route::delete('/books/{id}', [LibraryManagementController::class, 'destroyBook'])->whereNumber('id');

    Route::get('/books/{id}/copies', [LibraryManagementController::class, 'copies'])->whereNumber('id');
    Route::post('/books/{id}/copies', [LibraryManagementController::class, 'storeCopy'])->whereNumber('id');
    Route::patch('/copies/{id}', [LibraryManagementController::class, 'updateCopy'])->whereNumber('id');
    Route::post('/copies/{id}/verify', [LibraryManagementController::class, 'verifyCopy'])->whereNumber('id');

    Route::get('/loans', [LibraryManagementController::class, 'loans']);
    Route::post('/loans/issue', [LibraryManagementController::class, 'issue']);
    Route::post('/loans/{id}/return', [LibraryManagementController::class, 'returnLoan'])->whereNumber('id');
    Route::post('/loans/{id}/renew', [LibraryManagementController::class, 'renewLoan'])->whereNumber('id');
    Route::post('/loans/{id}/fine-payment', [LibraryManagementController::class, 'payFine'])->whereNumber('id');
    Route::post('/loans/{id}/waive-fine', [LibraryManagementController::class, 'waiveFine'])->whereNumber('id');

    Route::get('/reservations', [LibraryManagementController::class, 'reservations']);
    Route::post('/reservations', [LibraryManagementController::class, 'storeReservation']);
    Route::post('/reservations/{id}/fulfil', [LibraryManagementController::class, 'fulfilReservation'])->whereNumber('id');
    Route::post('/reservations/{id}/cancel', [LibraryManagementController::class, 'cancelReservation'])->whereNumber('id');
});
