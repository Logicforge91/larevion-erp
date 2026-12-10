<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/hr', [PortalController::class, 'hr'])->middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:hr', 'permission:hr.view'])->name('hr.portal');
