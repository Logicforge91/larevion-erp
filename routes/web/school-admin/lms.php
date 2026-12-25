<?php

use App\Http\Controllers\LmsAdminController;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth',
    'tenant.resolve',
    'tenant.member',
    'role:school_admin,school_owner,principal,teacher,super_admin',
    'subscription.module',
    'module.permission:lms',
])->group(function (): void {
    Route::get('/lms', [LmsAdminController::class, 'index'])
        ->defaults('module', 'lms')
        ->defaults('screen', 'courses')
        ->name('school-admin.lms.index');
    Route::get('/lms/{screen}', [LmsAdminController::class, 'show'])
        ->whereIn('screen', ['courses', 'lessons', 'study-materials', 'homework', 'quizzes', 'question-bank', 'submissions'])
        ->defaults('module', 'lms')
        ->name('school-admin.lms.screen');

    Route::get('/lms/courses/{course}', [LmsAdminController::class, 'showCourse'])
        ->whereNumber('course')->defaults('module', 'lms')->defaults('screen', 'courses')->name('school-admin.lms.courses.show');
    Route::get('/lms/question-banks/{questionBank}', [LmsAdminController::class, 'showQuestionBank'])
        ->whereNumber('questionBank')->defaults('module', 'lms')->defaults('screen', 'question-bank')->name('school-admin.lms.question-banks.show');
    Route::get('/lms/quizzes/{quiz}', [LmsAdminController::class, 'showQuiz'])
        ->whereNumber('quiz')->defaults('module', 'lms')->defaults('screen', 'quizzes')->name('school-admin.lms.quizzes.show');
    Route::post('/lms/quiz-attempts/{attempt}/evaluate', [LmsAdminController::class, 'evaluateQuizAttempt'])
        ->whereNumber('attempt')->defaults('module', 'lms')->defaults('screen', 'quizzes')->name('school-admin.lms.quiz-attempts.evaluate');

    Route::post('/lms/courses', [LmsAdminController::class, 'storeCourse'])
        ->defaults('module', 'lms')->defaults('screen', 'courses')->name('school-admin.lms.courses.store');
    Route::post('/lms/courses/{course}/publish', [LmsAdminController::class, 'publishCourse'])
        ->whereNumber('course')->defaults('module', 'lms')->defaults('screen', 'courses')->name('school-admin.lms.courses.publish');
    Route::post('/lms/courses/{course}/enroll', [LmsAdminController::class, 'enrollStudent'])
        ->whereNumber('course')->defaults('module', 'lms')->defaults('screen', 'courses')->name('school-admin.lms.courses.enroll');
    Route::post('/lms/lessons', [LmsAdminController::class, 'storeLesson'])
        ->defaults('module', 'lms')->defaults('screen', 'lessons')->name('school-admin.lms.lessons.store');
    Route::get('/lms/courses/{course}/lessons', [LmsAdminController::class, 'showCourse'])
        ->whereNumber('course')->defaults('module', 'lms')->defaults('screen', 'lessons')->name('school-admin.lms.courses.lessons');
    Route::post('/lms/courses/{course}/lessons', [LmsAdminController::class, 'storeCourseLesson'])
        ->whereNumber('course')->defaults('module', 'lms')->defaults('screen', 'lessons')->name('school-admin.lms.courses.lessons.store');
    Route::post('/lms/homework', [LmsAdminController::class, 'storeHomework'])
        ->defaults('module', 'lms')->defaults('screen', 'homework')->name('school-admin.lms.homework.store');
    Route::post('/lms/homework/{assignment}/publish', [LmsAdminController::class, 'publishHomework'])
        ->whereNumber('assignment')->defaults('module', 'lms')->defaults('screen', 'homework')->name('school-admin.lms.homework.publish');
    Route::post('/lms/question-banks', [LmsAdminController::class, 'storeQuestionBank'])
        ->defaults('module', 'lms')->defaults('screen', 'question-bank')->name('school-admin.lms.question-banks.store');
    Route::post('/lms/question-banks/{questionBank}/questions', [LmsAdminController::class, 'addQuestion'])
        ->whereNumber('questionBank')->defaults('module', 'lms')->defaults('screen', 'question-bank')->name('school-admin.lms.question-banks.questions.store');
    Route::post('/lms/quizzes', [LmsAdminController::class, 'storeQuiz'])
        ->defaults('module', 'lms')->defaults('screen', 'quizzes')->name('school-admin.lms.quizzes.store');
    Route::post('/lms/quizzes/{quiz}/publish', [LmsAdminController::class, 'publishQuiz'])
        ->whereNumber('quiz')->defaults('module', 'lms')->defaults('screen', 'quizzes')->name('school-admin.lms.quizzes.publish');
    Route::post('/lms/submissions/{submission}/evaluate', [LmsAdminController::class, 'evaluateSubmission'])
        ->whereNumber('submission')->defaults('module', 'lms')->defaults('screen', 'submissions')->name('school-admin.lms.submissions.evaluate');
});
