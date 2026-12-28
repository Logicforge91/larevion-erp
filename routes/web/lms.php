<?php

use App\Http\Controllers\LmsLearnerController;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth',
    'tenant.resolve',
    'tenant.member',
    'role:student',
    'subscription.feature:lms',
])->prefix('student/lms')->name('student.lms.')->group(function (): void {
    Route::get('/assignments', [LmsLearnerController::class, 'assignments'])
        ->name('assignments.index');
    Route::get('/assignments/{assignment}', [LmsLearnerController::class, 'assignment'])
        ->whereNumber('assignment')->name('assignments.show');
    Route::post('/assignments/{assignment}/submit', [LmsLearnerController::class, 'submitAssignment'])
        ->whereNumber('assignment')->name('assignments.submit');
    Route::get('/assignments/{assignment}/attachments/{attachment}/download', [LmsLearnerController::class, 'downloadAssignmentAttachment'])
        ->whereNumber(['assignment', 'attachment'])->name('assignments.attachments.download');
    Route::get('/courses/{course}', [LmsLearnerController::class, 'course'])
        ->whereNumber('course')->name('courses.show');
    Route::get('/courses/{course}/progress', [LmsLearnerController::class, 'course'])
        ->whereNumber('course')->name('courses.progress');
    Route::post('/lessons/{lesson}/progress', [LmsLearnerController::class, 'progress'])
        ->whereNumber('lesson')->name('lessons.progress');
    Route::get('/quizzes/{quiz}', [LmsLearnerController::class, 'quiz'])
        ->whereNumber('quiz')->name('quizzes.show');
    Route::get('/quizzes/{quiz}/attempts', [LmsLearnerController::class, 'quiz'])
        ->whereNumber('quiz')->name('quizzes.attempts');
    Route::post('/quizzes/{quiz}/attempts', [LmsLearnerController::class, 'startQuizAttempt'])
        ->whereNumber('quiz')->name('quizzes.attempts.start');
    Route::post('/quiz-attempts/{attempt}/submit', [LmsLearnerController::class, 'submitQuizAttempt'])
        ->whereNumber('attempt')->name('quiz-attempts.submit');
});
