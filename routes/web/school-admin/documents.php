<?php

use App\Http\Controllers\DocumentLibraryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal,accountant,hr'])->group(function (): void {
    Route::get('/workspace/modules/documents', [DocumentLibraryController::class, 'index'])->middleware(['permission:documents.view', 'module.permission:documents'])->name('school-admin.documents.index');
    Route::post('/workspace/modules/documents', [DocumentLibraryController::class, 'store'])->middleware(['permission:documents.upload', 'module.permission:documents'])->name('school-admin.documents.store');
    Route::get('/workspace/modules/documents/{id}/download', [DocumentLibraryController::class, 'download'])->whereNumber('id')->middleware(['permission:documents.view', 'module.permission:documents'])->name('school-admin.documents.download');
    Route::get('/workspace/modules/documents/{document}/versions/{version}/download', [DocumentLibraryController::class, 'downloadVersion'])->whereNumber(['document', 'version'])->middleware(['permission:documents.view', 'module.permission:documents'])->name('school-admin.documents.versions.download');
    Route::post('/workspace/modules/documents/{id}/review', [DocumentLibraryController::class, 'review'])->whereNumber('id')->middleware(['permission:documents.verify', 'module.permission:documents'])->name('school-admin.documents.review');
    Route::post('/workspace/modules/documents/templates', [DocumentLibraryController::class, 'storeTemplate'])->middleware(['permission:documents.manage_templates', 'module.permission:documents'])->name('school-admin.document-templates.store');
    Route::post('/workspace/modules/certificates/generate', [DocumentLibraryController::class, 'generateCertificate'])->middleware(['permission:certificates.generate', 'module.permission:certificates'])->name('school-admin.certificates.generate');
    Route::get('/workspace/modules/certificates/{id}/download', [DocumentLibraryController::class, 'downloadCertificate'])->whereNumber('id')->middleware(['permission:certificates.view', 'module.permission:certificates'])->name('school-admin.certificates.download');
    Route::get('/workspace/modules/finance/payment-receipts/{id}/print', [DocumentLibraryController::class, 'downloadReceipt'])->whereNumber('id')->middleware(['permission:fees.view', 'module.permission:finance'])->name('school-admin.payment-receipts.print');
    Route::post('/workspace/modules/id-cards/preview', [DocumentLibraryController::class, 'generateIdCards'])->middleware(['permission:certificates.generate', 'module.permission:id-cards'])->name('school-admin.id-cards.preview');
    Route::get('/workspace/modules/id-cards/preview/{file}', [DocumentLibraryController::class, 'showIdCards'])->where('file', '[A-Za-z0-9-]+\.pdf')->middleware(['permission:certificates.generate', 'module.permission:id-cards'])->name('school-admin.id-cards.preview.show');
});
