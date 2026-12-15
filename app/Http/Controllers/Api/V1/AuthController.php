<?php

namespace App\Http\Controllers\Api\V1;

use App\Auth\AuthenticationException;
use App\Auth\MfaChallengeService;
use App\Auth\SessionTokenService;
use App\Auth\TenantResolutionService;
use App\Auth\UnifiedAuthenticator;
use App\Auth\WorkspaceResolver;
use App\Http\Controllers\Controller;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthenticationAuditService;
use App\Services\InvitationService;
use App\Services\PasswordResetService;
use App\Services\PermissionService;
use App\Support\WorkspaceRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * Thin API adapter over the unified App\Auth module — the same login,
 * MFA, tenant, workspace and revocation behaviour as the web entry point.
 */
class AuthController extends Controller
{
    public function invite(Request $request, InvitationService $invitations, PermissionService $permissions, TenantResolutionService $tenants): JsonResponse
    {
        abort_unless($permissions->allowsForAction($request->user(), __CLASS__.'::invite / users invite'), 403, 'Permission denied.');
        $invitableRoles = WorkspaceRegistry::invitableRoles();
        $data = $request->validate(['email' => ['required', 'email'], 'role' => ['required', Rule::in($invitableRoles)]]);
        abort_if($data['role'] === 'super_admin' && ! app(PermissionService::class)->hasPlatformAccess($request->user()), 403, 'Only a platform administrator can invite a platform administrator.');
        abort_if(! app(PermissionService::class)->hasPlatformAccess($request->user()) && $data['role'] === 'school_admin', 403, 'Only a platform administrator can invite a school administrator.');
        $tenantId = $data['role'] === 'super_admin'
            ? null
            : $tenants->tenantIdForUser($request->user());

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
        $data = $request->validate(['invitation_token' => ['required', 'string'], 'name' => ['required', 'string', 'max:150'], 'password' => ['required', 'string', 'confirmed', PasswordRule::min(12)->letters()->numbers()]]);
        $user = $invitations->accept($data['invitation_token'], $data['name'], $data['password']);

        return response()->json(['data' => ['user' => $user], 'message' => 'Account created. Verify your email before signing in.'], 201);
    }

    public function verifyEmail(Request $request, string $id, string $hash): JsonResponse|RedirectResponse
    {
        $user = User::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        if (! $request->expectsJson()) {
            $target = $request->user()?->is($user) ? route('account.profile') : route('login');

            return redirect()->to($target)->with('status', 'Your email address has been verified. You can now sign in.');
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

    public function login(Request $request, UnifiedAuthenticator $authenticator, WorkspaceResolver $workspaces, TenantResolutionService $tenants): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'school_slug' => ['nullable', 'string', 'max:150'],
            'module' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $result = $authenticator->attempt(
                $request,
                $data['login'],
                $data['password'],
                $data['school_slug'] ?? null,
                tokenChannel: true,
                moduleHint: $data['module'] ?? null,
            );
        } catch (AuthenticationException $exception) {
            abort($exception->getStatusCode(), $exception->getMessage());
        }

        if ($result['mfa_required']) {
            return response()->json(array_filter([
                'mfa_required' => true,
                'challenge_token' => $result['challenge_token'],
            ], static fn (mixed $value): bool => $value !== null), 202);
        }

        return response()->json(['data' => [
            'user' => $result['user'],
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'tenant_id' => $tenants->tenantIdForUser($result['user']),
            'workspaces' => $workspaces->workspacesFor($result['user']),
        ]]);
    }

    public function logout(Request $request, SessionTokenService $sessions): JsonResponse
    {
        $sessions->logout($request);

        return response()->json(['message' => 'Signed out.']);
    }

    public function logoutAll(Request $request, SessionTokenService $sessions): JsonResponse
    {
        $sessions->logoutAll($request);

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
        $data = $request->validate(['email' => ['required', 'email'], 'token' => ['required', 'string'], 'password' => ['required', 'string', 'confirmed', PasswordRule::min(12)->letters()->numbers()]]);
        $status = $passwords->reset($data);

        return response()->json(['message' => __($status)], $status === Password::PasswordReset ? 200 : 422);
    }

    public function verifyOtp(Request $request, UnifiedAuthenticator $authenticator, WorkspaceResolver $workspaces, TenantResolutionService $tenants): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6'], 'challenge_token' => ['nullable', 'string', 'size:64']]);

        try {
            $result = $authenticator->completeMfaOtp($request, $data['code'], $data['challenge_token'] ?? null, tokenChannel: true);
        } catch (AuthenticationException $exception) {
            abort($exception->getStatusCode(), $exception->getMessage());
        }

        return $this->tokenResponse($result['user'], $result['token'], $workspaces, $tenants);
    }

    public function verifyMfa(Request $request, UnifiedAuthenticator $authenticator, WorkspaceResolver $workspaces, TenantResolutionService $tenants): JsonResponse
    {
        $data = $request->validate(['recovery_code' => ['required', 'string', 'max:64'], 'challenge_token' => ['nullable', 'string', 'size:64']]);

        try {
            $result = $authenticator->completeMfaRecoveryCode($request, $data['recovery_code'], $data['challenge_token'] ?? null, tokenChannel: true);
        } catch (AuthenticationException $exception) {
            abort($exception->getStatusCode(), $exception->getMessage());
        }

        return $this->tokenResponse($result['user'], $result['token'], $workspaces, $tenants);
    }

    public function me(Request $request, WorkspaceResolver $workspaces, TenantResolutionService $tenants): JsonResponse
    {
        $user = $request->user()->load([
            'tenantMemberships' => fn ($query) => $query
                ->withoutGlobalScope(TenantScope::class)
                ->where('status', 'active')
                ->with('tenant:id,name,slug,status'),
        ]);

        return response()->json([
            'data' => $user,
            'workspaces' => $workspaces->workspacesFor($user),
            'tenant_id' => $tenants->tenantIdForUser($user),
        ]);
    }

    public function sessions(Request $request, SessionTokenService $sessions): JsonResponse
    {
        return response()->json(['data' => $sessions->forUser($request->user())]);
    }

    public function deleteSession(Request $request, string $id, SessionTokenService $sessions): JsonResponse
    {
        $sessions->revoke($request->user(), $id);

        return response()->json(['message' => 'Session revoked.']);
    }

    public function changePassword(Request $request, SessionTokenService $sessions): JsonResponse
    {
        $data = $request->validate(['current_password' => ['required', 'current_password'], 'password' => ['required', 'string', 'confirmed', PasswordRule::min(12)->letters()->numbers()]]);
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        $sessions->revokeAllTokens($request->user());
        app(AuthenticationAuditService::class)->record('auth.password_changed', $request->user(), $request);

        return response()->json(['message' => 'Password changed. Sign in again on your other devices.']);
    }

    public function enableMfa(Request $request, MfaChallengeService $mfa): JsonResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        return response()->json(['data' => ['recovery_codes' => $mfa->enable($request->user())]]);
    }

    public function switchTenant(Request $request, TenantResolutionService $tenants): JsonResponse
    {
        $data = $request->validate(['tenant_id' => ['required', 'integer', 'exists:tenants,id']]);
        $tenants->switchTenant($request, Tenant::query()->findOrFail($data['tenant_id']));

        return response()->json(['data' => ['tenant' => $request->hasSession() ? $request->session()->get('tenant_id') : $data['tenant_id']]]);
    }

    private function tokenResponse(User $user, ?string $token, WorkspaceResolver $workspaces, TenantResolutionService $tenants): JsonResponse
    {
        return response()->json(['data' => [
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
            'tenant_id' => $tenants->tenantIdForUser($user),
            'workspaces' => $workspaces->workspacesFor($user),
        ]]);
    }
}
