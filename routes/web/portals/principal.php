<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/principal-portal', [PortalController::class, 'principal'])->middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:principal'])->name('principal.portal');
