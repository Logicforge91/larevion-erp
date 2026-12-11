<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/principal', [PortalController::class, 'principal'])->middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:principal', 'permission:academics.view'])->name('principal.portal');
