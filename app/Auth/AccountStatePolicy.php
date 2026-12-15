<?php

namespace App\Auth;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Services\ConfigurationService;

/**
 * The one account-state policy for every channel (web, API, vendor).
 *
 * Credential verification stays generic (an inactive account looks exactly
 * like a wrong password to unauthenticated callers); once credentials are
 * proven, this policy decides whether the account may establish an
 * authenticated session at all, and which workspace assignment it must have.
 */
class AccountStatePolicy
{
    public function __construct(
        private readonly TenantResolutionService $tenants,
        private readonly ConfigurationService $config,
    ) {}

    public function isActive(User $user): bool
    {
        return (bool) $user->is_active;
    }

    /**
     * @throws AuthenticationException
     */
    public function assertCanAuthenticate(User $user, ?string $schoolSlug = null): void
    {
        if (! $this->isActive($user)) {
            throw new AuthenticationException(403, 'This account has been disabled. Contact your administrator.');
        }

        if ($this->config->requireEmailVerification() && ! $user->hasVerifiedEmail()) {
            throw new AuthenticationException(403, 'Verify your email address before signing in.');
        }

        $schoolSlug = mb_strtolower(trim((string) $schoolSlug));
        if ($schoolSlug !== '' && $user->school_id) {
            $actualSlug = mb_strtolower((string) $user->school()->withoutGlobalScope(TenantScope::class)->value('slug'));
            if ($actualSlug !== '' && $actualSlug !== $schoolSlug) {
                throw new AuthenticationException(422, 'The school workspace does not match this account.', 'school_slug');
            }
        }

        $schoolScopedRoles = $this->config->schoolScopedRoles();
        if (in_array($user->role, $schoolScopedRoles, true) && blank($user->school_id)) {
            throw new AuthenticationException(403, 'This account is not assigned to a school workspace. Contact your administrator.');
        }

        if ($user->role === 'vendor' && ! $user->vendor()->exists()) {
            throw new AuthenticationException(403, 'This account does not have a vendor workspace.');
        }

        if ($user->school_id) {
            $school = $user->school()->withoutGlobalScope(TenantScope::class)->first(['id', 'status', 'tenant_id']);
            if ($school && $school->status !== 'active') {
                throw new AuthenticationException(423, 'This school workspace is not active.');
            }
        }

        $tenant = $this->tenants->forUser($user);
        if ($tenant && $tenant->status !== 'active') {
            throw new AuthenticationException(423, 'This workspace is not active.');
        }
    }

    /**
     * Gate for an already-authenticated identity (bearer token, session
     * resume, pending MFA challenge) whose account may have been disabled
     * after sign-in.
     */
    public function assertStillActive(User $user): void
    {
        if (! $this->isActive($user)) {
            throw new AuthenticationException(403, 'This account has been disabled. Contact your administrator.');
        }
    }
}
