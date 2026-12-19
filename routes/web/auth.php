<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\GlobalSearchController;
use Illuminate\Support\Facades\Route;

/*
 * Unified authentication boundary: one login entry point for every role.
 * The `module` query value is only a preselection hint — after sign-in,
 * the user's role determines the available workspace. The deprecated
 * per-role URLs were removed in Phase 4 (flag-gated compatibility
 * redirects live in legacy.php, see config/legacy.php).
 */
Route::get('/login', [AccountController::class, 'loginForm'])->name('login');
Route::post('/login', [AccountController::class, 'authenticate'])->middleware('throttle:login')->name('login.store');
Route::get('/register', [AccountController::class, 'registerForm'])->name('register');
Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
Route::get('/schools/register', [AccountController::class, 'registerSchoolForm'])->name('school.register');
Route::post('/schools/register', [AccountController::class, 'registerSchool'])->middleware('throttle:5,1')->name('school.register.store');
Route::permanentRedirect('/register-school', '/schools/register');
Route::get('/invitations/accept', [AccountController::class, 'acceptInvitationForm'])->name('invitations.accept');
Route::post('/invitations/accept', [AccountController::class, 'acceptInvitation'])->middleware('throttle:5,1')->name('invitations.accept.store');
Route::get('/email/verify', [AccountController::class, 'emailVerificationNotice'])->middleware('auth')->name('verification.notice');
Route::get('/forgot-password', [AccountController::class, 'forgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [AccountController::class, 'sendPasswordResetLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [AccountController::class, 'resetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [AccountController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
Route::get('/login/challenge', [AccountController::class, 'challenge'])->name('auth.challenge');
Route::post('/login/challenge/otp', [AccountController::class, 'verifyOtp'])->middleware('throttle:5,1')->name('auth.challenge.otp');
Route::post('/login/challenge/recovery', [AccountController::class, 'verifyRecoveryCode'])->middleware('throttle:5,1')->name('auth.challenge.recovery');
Route::post('/logout', [AccountController::class, 'logout'])->middleware('auth')->name('account.logout');
Route::post('/tenant/switch', [AccountController::class, 'switchTenant'])->middleware('auth')->name('dashboard.tenant.switch');
Route::get('/account/profile', [AccountController::class, 'profile'])->middleware('auth')->name('account.profile');
Route::patch('/account/profile', [AccountController::class, 'updateProfile'])->middleware('auth')->name('account.profile.update');
Route::get('/account/security', [AccountController::class, 'security'])->middleware('auth')->name('account.security');
Route::post('/account/security/password', [AccountController::class, 'updatePassword'])->middleware('auth')->name('account.password.update');
Route::post('/account/security/mfa/enable', [AccountController::class, 'enableMfa'])->middleware('auth')->name('account.mfa.enable');
Route::post('/account/security/sessions/revoke', [AccountController::class, 'revokeSession'])->middleware('auth')->name('account.sessions.revoke');
Route::post('/account/security/sessions/revoke-others', [AccountController::class, 'revokeOtherSessions'])->middleware('auth')->name('account.sessions.revoke-others');
Route::post('/account/email/resend-verification', [AccountController::class, 'resendVerification'])->middleware('auth')->name('account.verification.resend');
Route::get('/account/workspaces', [AccountController::class, 'workspaces'])->middleware('auth')->name('account.workspaces');
Route::get('/search', GlobalSearchController::class)->middleware('auth')->name('global.search');
Route::get('/account/notifications', [AccountController::class, 'notifications'])->middleware(['auth', 'tenant.resolve', 'tenant.member'])->name('account.notifications');
Route::post('/account/notifications/read-all', [AccountController::class, 'markAllNotificationsRead'])->middleware(['auth', 'tenant.resolve', 'tenant.member'])->name('account.notifications.read-all');
Route::post('/account/notifications/{id}/read', [AccountController::class, 'markNotificationRead'])->middleware(['auth', 'tenant.resolve', 'tenant.member'])->name('account.notifications.read');
Route::post('/account/notifications/{id}/unread', [AccountController::class, 'markNotificationUnread'])->middleware(['auth', 'tenant.resolve', 'tenant.member'])->name('account.notifications.unread');
Route::get('/account/preferences', [AccountController::class, 'preferences'])->middleware(['auth', 'tenant.resolve', 'tenant.member'])->name('account.preferences');
Route::patch('/account/preferences', [AccountController::class, 'updatePreferences'])->middleware(['auth', 'tenant.resolve', 'tenant.member'])->name('account.preferences.update');
Route::patch('/account/navigation', [AccountController::class, 'updateNavigationPreferences'])->middleware('auth')->name('account.navigation.update');
Route::get('/account/subscription', [AccountController::class, 'subscription'])->middleware('auth')->name('account.subscription');
Route::post('/account/subscription', [AccountController::class, 'subscribe'])->middleware('auth')->name('account.subscription.store');

require __DIR__.'/auth/legacy.php';
