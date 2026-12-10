<?php

use App\Http\Controllers\DocumentLibraryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal,accountant,hr'])->group(function (): void {
    Route::get('/school-admin/documents', [DocumentLibraryController::class, 'index'])->middleware('permission:documents.view')->name('school-admin.documents.index');
    Route::post('/school-admin/documents', [DocumentLibraryController::class, 'store'])->middleware('permission:documents.upload')->name('school-admin.documents.store');
    Route::get('/school-admin/documents/{id}/download', [DocumentLibraryController::class, 'download'])->whereNumber('id')->middleware('permission:documents.view')->name('school-admin.documents.download');
    Route::get('/school-admin/documents/{document}/versions/{version}/download', [DocumentLibraryController::class, 'downloadVersion'])->whereNumber(['document', 'version'])->middleware('permission:documents.view')->name('school-admin.documents.versions.download');
    Route::post('/school-admin/documents/{id}/review', [DocumentLibraryController::class, 'review'])->whereNumber('id')->middleware('permission:documents.verify')->name('school-admin.documents.review');
    Route::post('/school-admin/document-templates', [DocumentLibraryController::class, 'storeTemplate'])->middleware('permission:documents.manage_templates')->name('school-admin.document-templates.store');
    Route::post('/school-admin/certificates/generate', [DocumentLibraryController::class, 'generateCertificate'])->middleware('permission:certificates.generate')->name('school-admin.certificates.generate');
    Route::get('/school-admin/certificates/{id}/download', [DocumentLibraryController::class, 'downloadCertificate'])->whereNumber('id')->middleware('permission:certificates.view')->name('school-admin.certificates.download');
    Route::get('/school-admin/payment-receipts/{id}/print', [DocumentLibraryController::class, 'downloadReceipt'])->whereNumber('id')->middleware('permission:fees.view')->name('school-admin.payment-receipts.print');
    Route::post('/school-admin/id-cards/preview', [DocumentLibraryController::class, 'generateIdCards'])->middleware('permission:certificates.generate')->name('school-admin.id-cards.preview');
    Route::get('/school-admin/id-cards/preview/{file}', [DocumentLibraryController::class, 'showIdCards'])->where('file', '[A-Za-z0-9-]+\.html')->middleware('permission:certificates.generate')->name('school-admin.id-cards.preview.show');
});
