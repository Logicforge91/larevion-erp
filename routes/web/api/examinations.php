<?php

use App\Http\Controllers\Api\V1\ExaminationManagementController;
use Illuminate\Support\Facades\Route;

$registerExaminationRoutes = static function (string $namePrefix = ''): void {
    Route::get('/exams', [ExaminationManagementController::class, 'index'])->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::post('/exams', [ExaminationManagementController::class, 'store'])->middleware(['permission:examinations.create', 'subscription.feature:examinations']);
    Route::get('/exam-types', [ExaminationManagementController::class, 'examTypes'])->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::post('/exam-types', [ExaminationManagementController::class, 'storeExamType'])->middleware(['permission:examinations.create', 'subscription.feature:examinations']);
    Route::get('/exams/{id}/schedules', [ExaminationManagementController::class, 'schedules'])->whereNumber('id')->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::post('/exams/{id}/schedules', [ExaminationManagementController::class, 'storeSchedule'])->whereNumber('id')->middleware(['permission:examinations.update', 'subscription.feature:examinations']);
    Route::get('/grading-systems', [ExaminationManagementController::class, 'gradingSystems'])->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::post('/grading-systems', [ExaminationManagementController::class, 'storeGradingSystem'])->middleware(['permission:examinations.create', 'subscription.feature:examinations']);
    Route::post('/exams/{id}/marks/bulk', [ExaminationManagementController::class, 'bulkMarks'])->whereNumber('id')->middleware(['permission:examinations.update', 'subscription.feature:examinations']);
    Route::post('/exams/{id}/marks/verify', [ExaminationManagementController::class, 'verifyMarks'])->whereNumber('id')->middleware(['permission:examinations.verify', 'subscription.feature:examinations']);
    Route::post('/exams/{id}/results/calculate', [ExaminationManagementController::class, 'calculateResults'])->whereNumber('id')->middleware(['permission:examinations.update', 'subscription.feature:examinations']);
    Route::get('/exams/{id}/results/preview', [ExaminationManagementController::class, 'previewResults'])->whereNumber('id')->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::post('/exams/{id}/results/approve', [ExaminationManagementController::class, 'approveResults'])->whereNumber('id')->middleware(['permission:examinations.approve', 'subscription.feature:examinations']);
    Route::post('/exams/{id}/results/publish', [ExaminationManagementController::class, 'publishResults'])->whereNumber('id')->middleware(['permission:examinations.publish', 'subscription.feature:examinations']);
    Route::get('/exams/{id}/performance', [ExaminationManagementController::class, 'performance'])->whereNumber('id')->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::get('/students/{id}/results', [ExaminationManagementController::class, 'studentResults'])->whereNumber('id')->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::get('/students/{id}/report-cards', [ExaminationManagementController::class, 'studentReportCards'])->whereNumber('id')->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::get('/students/{id}/report-cards/{reportCard}/pdf', [ExaminationManagementController::class, 'studentReportCardPdf'])
        ->whereNumber(['id', 'reportCard'])
        ->middleware(['permission:examinations.view', 'subscription.feature:examinations'])
        ->name($namePrefix.'examinations.student-report-card-pdf');
    Route::post('/revaluation-requests', [ExaminationManagementController::class, 'createRevaluationRequest'])->middleware(['permission:examinations.revaluation', 'subscription.feature:examinations']);
    Route::post('/revaluation-requests/{id}/review', [ExaminationManagementController::class, 'reviewRevaluationRequest'])->whereNumber('id')->middleware(['permission:examinations.approve', 'subscription.feature:examinations']);
};

Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(static function () use ($registerExaminationRoutes): void {
    $registerExaminationRoutes();
});
Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(static function () use ($registerExaminationRoutes): void {
    $registerExaminationRoutes('api.v1.');
});
