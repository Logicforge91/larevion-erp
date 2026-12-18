<?php

use App\Http\Controllers\DocumentLibraryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal,accountant,hr'])->group(function (): void {
    Route::get('/documents', [DocumentLibraryController::class, 'index'])->middleware(['permission', 'module.permission:documents'])->name('school-admin.documents.index');
    Route::post('/documents', [DocumentLibraryController::class, 'store'])->middleware(['permission', 'module.permission:documents'])->name('school-admin.documents.store');
    Route::get('/documents/{id}/download', [DocumentLibraryController::class, 'download'])->whereNumber('id')->middleware(['permission', 'module.permission:documents'])->name('school-admin.documents.download');
    Route::get('/documents/{document}/versions/{version}/download', [DocumentLibraryController::class, 'downloadVersion'])->whereNumber(['document', 'version'])->middleware(['permission', 'module.permission:documents'])->name('school-admin.documents.versions.download');
    Route::post('/documents/{id}/review', [DocumentLibraryController::class, 'review'])->whereNumber('id')->middleware(['permission', 'module.permission:documents'])->name('school-admin.documents.review');
    Route::post('/documents/templates', [DocumentLibraryController::class, 'storeTemplate'])->middleware(['permission', 'module.permission:documents'])->name('school-admin.document-templates.store');
    Route::post('/certificates/generate', [DocumentLibraryController::class, 'generateCertificate'])->middleware(['permission', 'module.permission:certificates'])->name('school-admin.certificates.generate');
    Route::get('/certificates/{id}/download', [DocumentLibraryController::class, 'downloadCertificate'])->whereNumber('id')->middleware(['permission', 'module.permission:certificates'])->name('school-admin.certificates.download');
    Route::get('/finance/payment-receipts/{id}/print', [DocumentLibraryController::class, 'downloadReceipt'])->whereNumber('id')->middleware(['permission', 'module.permission:finance'])->name('school-admin.payment-receipts.print');
    Route::post('/finance/payment-receipts/{id}/queue', [DocumentLibraryController::class, 'downloadReceipt'])->whereNumber('id')->middleware(['permission', 'module.permission:finance'])->name('school-admin.payment-receipts.queue');
    Route::post('/id-cards/preview', [DocumentLibraryController::class, 'generateIdCards'])->middleware(['permission', 'module.permission:id-cards'])->name('school-admin.id-cards.preview');
    Route::get('/id-cards/preview/{file}', [DocumentLibraryController::class, 'showIdCards'])->where('file', '[A-Za-z0-9-]+\.pdf')->middleware(['permission', 'module.permission:id-cards'])->name('school-admin.id-cards.preview.show');
});
