<?php

use App\Http\Controllers\SchoolAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/workspace', [SchoolAdminController::class, 'index'])
    ->middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin', 'permission:dashboard.view'])
    ->name('school-admin.dashboard');
