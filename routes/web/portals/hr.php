<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/hr-portal', [PortalController::class, 'hr'])->middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:hr'])->name('hr.portal');
