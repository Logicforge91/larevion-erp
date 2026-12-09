<?php

use App\Http\Controllers\SchoolAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/school-admin', [SchoolAdminController::class, 'index'])
    ->middleware(['auth', 'role:school_admin'])
    ->name('school-admin.dashboard');
