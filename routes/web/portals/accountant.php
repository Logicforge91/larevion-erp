<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/accountant', [PortalController::class, 'accountant'])->middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:accountant', 'permission:fees.view'])->name('accountant.portal');
