<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthenticationAuditService;
use App\Services\AuthService;
use App\Services\InvitationService;
use App\Services\LoginAction;
use App\Services\MfaService;
use App\Services\OtpService;
use App\Services\PasswordResetService;
use App\Services\PermissionService;
use App\Services\SessionService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function invite(Request $request, InvitationService $invitations, PermissionService $permissions): JsonResponse
    {
        abort_unless($permissions->allows($request->user(), 'users.invite'), 403, 'Permission denied.');
        $invitableRoles = collect(config('portals.invitation_roles', []))
            ->map(fn (string $module): ?string => config('portals.modules.'.$module.'.role'))
            ->filter()
            ->values()
            ->all();
        $data = $request->validate(['email' => ['required', 'email'], 'role' => ['required', Rule::in($invitableRoles)]]);
        abort_if($data['role'] === 'super_admin' && $request->user()->role !== 'super_admin', 403, 'Only a platform administrator can invite a platform administrator.');
        abort_if($request->user()->role !== 'super_admin' && $data['role'] === 'school_admin', 403, 'Only a platform administrator can invite a school administrator.');
        $tenantId = $data['role'] === 'super_admin'
            ? null
            : (app(TenantContext::class)->id() ?? $request->user()->school?->tenant_id);

        abort_unless($tenantId, 422, 'Select an active school workspace before inviting this role.');
        abort_unless(
            Tenant::withoutGlobalScope(TenantScope::class)
                ->whereKey($tenantId)
                ->where('status', 'active')
                ->exists(),
            423,
            'This school workspace is not active.',
        );

        return response()->json(['data' => ['invitation_token' => $invitations->invite($data['email'], $data['role'], $tenantId, $request->user()->id)]], 201);
    }

    public function register(Request $request, InvitationService $invitations): JsonResponse
    {
        $data = $request->validate(['invitation_token' => ['required', 'string'], 'name' => ['required', 'string', 'max:150'], 'password' => ['required', 'string', 'min:12', 'confirmed']]);
        $user = $invitations->accept($data['invitation_token'], $data['name'], $data['password']);

        return response()->json(['data' => ['user' => $user], 'message' => 'Account created. Verify your email before signing in.'], 201);
    }

    public function verifyEmail(Request $request, string $id, string $hash): JsonResponse
    {
        $user = User::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return response()->json(['message' => 'Email address verified.']);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email address is already verified.']);
        }
        $request->user()->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification link sent.']);
    }

    public function login(Request $request, LoginAction $login): JsonResponse
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:255'], 'password' => ['required', 'string']]);
        $result = $login->attempt($request, $data['login'], $data['password']);
        if ($result['mfa_required'] ?? false) {
            return response()->json(array_filter([
                'mfa_required' => true,
                'challenge_token' => $result['challenge_token'] ?? null,
            ], static fn (mixed $value): bool => $value !== null), 202);
        }

        return response()->json(['data' => ['user' => $result['user'], 'token' => $result['token'], 'token_type' => 'Bearer']]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->attributes->get('access_token_id');
        if ($token) {
            app(AuthenticationAuditService::class)->record('auth.logout', $request->user(), $request);
            DB::table('personal_access_tokens')->where('id', $token)->where('user_id', $request->user()->id)->delete();
        }
        if ($request->hasSession()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Signed out.']);
    }

    public function logoutAll(Request $request, SessionService $sessions): JsonResponse
    {
        app(AuthenticationAuditService::class)->record('auth.logout_all', $request->user(), $request);
        $sessions->revokeOthers($request->user(), $request->hasSession() ? $request->session()->getId() : null);
        DB::table('personal_access_tokens')->where('user_id', $request->user()->id)->delete();
        if ($request->hasSession()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'All sessions have been revoked.']);
    }

    public function forgotPassword(Request $request, PasswordResetService $passwords): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $passwords->send($data['email']);

        return response()->json(['message' => 'If the account exists, a password reset link has been sent.']);
    }

    public function resetPassword(Request $request, PasswordResetService $passwords): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'token' => ['required', 'string'], 'password' => ['required', 'string', 'min:12', 'confirmed']]);
        $status = $passwords->reset($data);

        return response()->json(['message' => __($status)], $status === Password::PasswordReset ? 200 : 422);
    }

    public function verifyOtp(Request $request, OtpService $otp, AuthService $auth): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6'], 'challenge_token' => ['nullable', 'string', 'size:64']]);
        $user = $this->pendingMfaUser($request, $data['challenge_token'] ?? null);
        abort_unless($otp->verify($user, $data['code']), 422, 'The verification code is invalid or expired.');
        $this->forgetPendingMfa($request, $data['challenge_token'] ?? null);
        $auth->establish($request, $user);

        return $this->issueToken($request, $user);
    }

    public function verifyMfa(Request $request, MfaService $mfa, AuthService $auth): JsonResponse
    {
        $data = $request->validate(['recovery_code' => ['required', 'string', 'max:64'], 'challenge_token' => ['nullable', 'string', 'size:64']]);
        $user = $this->pendingMfaUser($request, $data['challenge_token'] ?? null);
        abort_unless($mfa->verifyRecoveryCode($user, $data['recovery_code']), 422, 'The recovery code is invalid or already used.');
        $this->forgetPendingMfa($request, $data['challenge_token'] ?? null);
        $auth->establish($request, $user);

        return $this->issueToken($request, $user);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->load([
            'tenantMemberships' => fn ($query) => $query
                ->withoutGlobalScope(TenantScope::class)
                ->where('status', 'active')
                ->with('tenant:id,name,slug,status'),
        ])]);
    }

    public function sessions(Request $request, SessionService $sessions): JsonResponse
    {
        return response()->json(['data' => $sessions->for($request->user())]);
    }

    public function deleteSession(Request $request, string $id, SessionService $sessions): JsonResponse
    {
        $sessions->revoke($request->user(), $id);

        return response()->json(['message' => 'Session revoked.']);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate(['current_password' => ['required', 'current_password'], 'password' => ['required', 'string', 'min:12', 'confirmed']]);
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        DB::table('personal_access_tokens')->where('user_id', $request->user()->id)->delete();
        app(AuthenticationAuditService::class)->record('auth.password_changed', $request->user(), $request);

        return response()->json(['message' => 'Password changed. Sign in again on your other devices.']);
    }

    public function enableMfa(Request $request, MfaService $mfa): JsonResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        return response()->json(['data' => ['recovery_codes' => $mfa->enable($request->user())]]);
    }

    public function switchTenant(Request $request, AuthService $auth): JsonResponse
    {
        $data = $request->validate(['tenant_id' => ['required', 'integer', 'exists:tenants,id']]);
        $auth->switchTenant($request, Tenant::query()->findOrFail($data['tenant_id']));

        return response()->json(['data' => ['tenant' => $request->hasSession() ? $request->session()->get('tenant_id') : $data['tenant_id']]]);
    }

    private function issueToken(Request $request, User $user): JsonResponse
    {
        $token = Str::random(64);
        $tenantId = $user->school()->withoutGlobalScope(TenantScope::class)->value('tenant_id');
        DB::table('personal_access_tokens')->insert(['user_id' => $user->id, 'tenant_id' => $tenantId, 'name' => $request->userAgent() ?: 'API session', 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(30), 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['data' => ['user' => $user, 'token' => $token, 'token_type' => 'Bearer']]);
    }

    private function pendingMfaUser(Request $request, ?string $challengeToken): User
    {
        $userId = $request->hasSession() ? $request->session()->get('auth.pending_user_id') : null;
        if (! $userId && $challengeToken) {
            $userId = Cache::get('auth:api-mfa:'.hash('sha256', $challengeToken));
        }

        abort_unless($userId, 403, 'Your sign-in request has expired.');

        return User::withoutGlobalScope(TenantScope::class)->whereKey($userId)->where('is_active', true)->firstOrFail();
    }

    private function forgetPendingMfa(Request $request, ?string $challengeToken): void
    {
        if ($request->hasSession()) {
            $request->session()->forget('auth.pending_user_id');
        }
        if ($challengeToken) {
            Cache::forget('auth:api-mfa:'.hash('sha256', $challengeToken));
        }
    }
}
