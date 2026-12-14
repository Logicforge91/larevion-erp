<?php

namespace App\Services;

use App\Auth\AccountStatePolicy;
use App\Auth\UnifiedAuthenticator;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * @deprecated Use App\Auth\UnifiedAuthenticator. Kept as a delegating
 * wrapper so existing callers keep one behaviour: the unified module.
 */
class LoginAction
{
    public function __construct(
        private readonly AuthenticationAuditService $audit,
        private readonly AccountStatePolicy $accounts,
    ) {}

    /**
     * @return array{user: User|null, token: string|null, mfa_required?: bool, challenge_token?: string}
     */
    public function attempt(Request $request, string $login, string $password, ?string $schoolSlug = null): array
    {
        $result = app(UnifiedAuthenticator::class)->attempt($request, $login, $password, $schoolSlug, tokenChannel: true);

        return [
            'user' => $result['user'],
            'token' => $result['token'],
            ...($result['mfa_required'] ? array_filter(['mfa_required' => true, 'challenge_token' => $result['challenge_token']]) : []),
        ];
    }

    public function verifyCredentials(Request $request, string $login, string $password, ?string $schoolSlug = null): User
    {
        $user = app(UnifiedAuthenticator::class)->verifyCredentials($request, $login, $password, $schoolSlug);
        $this->accounts->assertCanAuthenticate($user, $schoolSlug);

        return $user;
    }
}
