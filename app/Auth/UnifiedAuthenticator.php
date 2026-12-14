<?php

namespace App\Auth;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Services\AuthenticationAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * The one login entry point behind both the web `/login` form and the API
 * `POST /api/v1/auth/login`.
 *
 * Flow: verify credentials (with the shared login-attempt lockout) ->
 * account-state policy -> MFA challenge when enabled -> establish the web
 * session or issue an API token. The requested workspace/module is only a
 * hint carried for preselection; it never gates authentication — the
 * user's role resolves the workspace after sign-in (see WorkspaceResolver).
 */
class UnifiedAuthenticator
{
    public function __construct(
        private readonly AuthenticationAuditService $audit,
        private readonly AccountStatePolicy $accounts,
        private readonly MfaChallengeService $mfa,
        private readonly SessionTokenService $sessions,
    ) {}

    /**
     * @return array{user: User|null, token: string|null, mfa_required: bool, challenge_token: string|null}
     *
     * @throws AuthenticationException
     */
    public function attempt(
        Request $request,
        string $login,
        string $password,
        ?string $schoolSlug = null,
        bool $tokenChannel = false,
        ?string $moduleHint = null,
        bool $remember = false,
    ): array {
        $user = $this->verifyCredentials($request, $login, $password, $schoolSlug);
        $this->accounts->assertCanAuthenticate($user, $schoolSlug);

        if ($this->mfa->requiresChallenge($user)) {
            if ($request->hasSession() && $remember) {
                $request->session()->put('auth.pending_remember', true);
            }
            $challenge = $this->mfa->startChallenge($request, $user, $moduleHint);

            return [
                'user' => null,
                'token' => null,
                'mfa_required' => true,
                'challenge_token' => $challenge['challenge_token'],
            ];
        }

        if ($tokenChannel) {
            $issued = $this->sessions->establishApiSession($request, $user);

            return ['user' => $user, 'token' => $issued['plain'], 'mfa_required' => false, 'challenge_token' => null];
        }

        $this->sessions->establishWebSession($request, $user, $remember);

        return ['user' => $user, 'token' => null, 'mfa_required' => false, 'challenge_token' => null];
    }

    /**
     * Complete an MFA challenge and establish the session/token exactly as
     * {@see self::attempt()} would have without a second factor.
     *
     * @return array{user: User, token: string|null}
     */
    public function completeMfaOtp(Request $request, string $code, ?string $challengeToken = null, bool $tokenChannel = false, bool $remember = false): array
    {
        $user = $this->mfa->completeOtp($request, $code, $challengeToken);

        return $this->establishAfterMfa($request, $user, $tokenChannel, $remember);
    }

    /**
     * @return array{user: User, token: string|null}
     */
    public function completeMfaRecoveryCode(Request $request, string $code, ?string $challengeToken = null, bool $tokenChannel = false, bool $remember = false): array
    {
        $user = $this->mfa->completeRecoveryCode($request, $code, $challengeToken);

        return $this->establishAfterMfa($request, $user, $tokenChannel, $remember);
    }

    /**
     * @throws AuthenticationException
     */
    public function verifyCredentials(Request $request, string $login, string $password, ?string $schoolSlug = null): User
    {
        $normalizedLogin = mb_strtolower(trim($login));
        $normalizedSchoolSlug = mb_strtolower(trim((string) $schoolSlug));
        $recentFailures = DB::table('login_attempts')
            ->whereRaw('LOWER(login) = ?', [$normalizedLogin])
            ->where('ip_address', $request->ip())
            ->where('successful', false)
            ->where('created_at', '>=', now()->subMinutes(15))
            ->count();
        if ($recentFailures >= 10) {
            throw new AuthenticationException(429, 'Too many unsuccessful login attempts. Try again later.');
        }

        $userQuery = User::withoutGlobalScope(TenantScope::class)
            ->where(fn ($query) => $query->whereRaw('LOWER(email) = ?', [$normalizedLogin])->orWhereRaw('LOWER(username) = ?', [$normalizedLogin]))
            ->when($normalizedSchoolSlug !== '', fn ($query) => $query->whereHas('school', fn ($schoolQuery) => $schoolQuery
                ->withoutGlobalScope(TenantScope::class)
                ->whereRaw('LOWER(slug) = ?', [$normalizedSchoolSlug])
                ->where('status', 'active')));
        $user = $userQuery->first();
        $valid = $user && $this->accounts->isActive($user) && Hash::check($password, $user->password);

        DB::table('login_attempts')->insert([
            'login' => $normalizedLogin,
            'ip_address' => $request->ip(),
            'successful' => (bool) $valid,
            'created_at' => now(),
        ]);
        if (! $valid) {
            $this->audit->record('auth.login.failed', $user, $request, ['login' => $normalizedLogin]);
            throw new AuthenticationException(422, 'The supplied credentials are invalid.');
        }
        $this->audit->record('auth.login.credentials_verified', $user, $request, ['login' => $normalizedLogin]);

        return $user;
    }

    /**
     * @return array{user: User, token: string|null}
     */
    private function establishAfterMfa(Request $request, User $user, bool $tokenChannel, bool $remember): array
    {
        if ($tokenChannel) {
            $issued = $this->sessions->establishApiSession($request, $user);

            return ['user' => $user, 'token' => $issued['plain']];
        }
        $this->sessions->establishWebSession($request, $user, $remember);

        return ['user' => $user, 'token' => null];
    }
}
