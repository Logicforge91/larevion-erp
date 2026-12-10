<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/accountant-portal', [PortalController::class, 'accountant'])->middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:accountant'])->name('accountant.portal');
