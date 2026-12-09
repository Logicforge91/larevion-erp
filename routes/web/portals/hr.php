<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/hr-portal', [PortalController::class, 'hr'])->middleware(['auth', 'role:hr'])->name('hr.portal');
