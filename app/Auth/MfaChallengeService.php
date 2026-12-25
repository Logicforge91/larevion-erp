<?php

namespace App\Auth;

use App\Models\MfaRecoveryCode;
use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
use App\Services\AuthenticationAuditService;
use App\Services\ConfigurationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * The one MFA/OTP flow for web and API alike.
 *
 * Enabling MFA creates recovery codes; sign-in with MFA enabled sends a
 * six-digit email OTP and parks a pending challenge — in the web session
 * for browser requests, or behind an opaque `challenge_token` (cache) for
 * token-channel requests. Both OTP and recovery-code completion funnel
 * through here and re-check the account-state policy before the caller
 * establishes the session.
 */
class MfaChallengeService
{
    public function __construct(
        private readonly AuthenticationAuditService $audit,
        private readonly AccountStatePolicy $accounts,
        private readonly ConfigurationService $config,
    ) {}

    public function requiresChallenge(User $user): bool
    {
        return (bool) $user->mfa_enabled;
    }

    public function sendOtp(User $user): void
    {
        $code = (string) random_int(100000, 999999);
        Cache::put('auth:otp:'.$user->id, hash('sha256', $code), now()->addMinutes($this->config->mfaChallengeTtlMinutes()));
        Notification::route('mail', $user->email)->notify(new LoginOtpNotification($code));
    }

    public function verifyOtpForUser(User $user, string $code): bool
    {
        $key = 'auth:otp:'.$user->id;
        $hash = Cache::get($key);
        if (! is_string($hash) || ! hash_equals($hash, hash('sha256', $code))) {
            return false;
        }
        Cache::forget($key);

        return true;
    }

    /**
     * @return list<string> plain recovery codes (shown once, to the owner)
     */
    public function enable(User $user): array
    {
        $codes = [];
        DB::transaction(function () use ($user, &$codes): void {
            MfaRecoveryCode::query()->where('user_id', $user->id)->delete();
            foreach (range(1, 8) as $_) {
                $code = strtoupper(bin2hex(random_bytes(5)));
                $codes[] = $code;
                MfaRecoveryCode::query()->create(['user_id' => $user->id, 'code_hash' => hash('sha256', $code)]);
            }
            $user->forceFill(['mfa_enabled' => true])->save();
        });
        $this->audit->record('auth.mfa.enabled', $user);

        return $codes;
    }

    public function verifyRecoveryCodeForUser(User $user, string $code): bool
    {
        $hash = hash('sha256', strtoupper(trim($code)));

        $recoveryCode = MfaRecoveryCode::query()
            ->where('user_id', $user->id)
            ->where('code_hash', $hash)
            ->whereNull('used_at')
            ->first();
        $verified = $recoveryCode !== null;
        $recoveryCode?->update(['used_at' => now()]);
        if ($verified) {
            $this->audit->record('auth.mfa.recovery_code_used', $user);
        }

        return $verified;
    }

    /**
     * Start a challenge for a credential-verified user.
     *
     * @return array{mfa_required: true, challenge_token: string|null}
     */
    public function startChallenge(Request $request, User $user, ?string $moduleHint = null): array
    {
        $this->sendOtp($user);
        $this->audit->record('auth.mfa.challenge_sent', $user, $request);

        if ($request->hasSession()) {
            $request->session()->put('auth.pending_user_id', $user->id);
            if ($moduleHint !== null) {
                $request->session()->put('auth.pending_module', $moduleHint);
            }

            return ['mfa_required' => true, 'challenge_token' => null];
        }

        $challengeToken = Str::random(64);
        Cache::put('auth:api-mfa:'.hash('sha256', $challengeToken), $user->id, now()->addMinutes($this->config->mfaChallengeTtlMinutes()));

        return ['mfa_required' => true, 'challenge_token' => $challengeToken];
    }

    public function pendingUser(Request $request, ?string $challengeToken = null): User
    {
        $userId = $request->hasSession() ? $request->session()->get('auth.pending_user_id') : null;
        if (! $userId && $challengeToken) {
            $userId = Cache::get('auth:api-mfa:'.hash('sha256', $challengeToken));
        }
        abort_unless($userId, 403, 'Your sign-in request has expired.');

        $user = User::withoutGlobalScope(TenantScope::class)->whereKey($userId)->firstOrFail();
        $this->accounts->assertStillActive($user);

        return $user;
    }

    public function completeOtp(Request $request, string $code, ?string $challengeToken = null): User
    {
        $user = $this->pendingUser($request, $challengeToken);
        if (! $this->verifyOtpForUser($user, $code)) {
            throw new AuthenticationException(422, 'The verification code is invalid or expired.', 'code');
        }
        $this->forgetPending($request, $challengeToken);

        return $user;
    }

    public function completeRecoveryCode(Request $request, string $code, ?string $challengeToken = null): User
    {
        $user = $this->pendingUser($request, $challengeToken);
        if (! $this->verifyRecoveryCodeForUser($user, $code)) {
            throw new AuthenticationException(422, 'The recovery code is invalid or already used.', 'recovery_code');
        }
        $this->forgetPending($request, $challengeToken);

        return $user;
    }

    public function forgetPending(Request $request, ?string $challengeToken = null): void
    {
        if ($request->hasSession()) {
            $request->session()->forget(['auth.pending_user_id', 'auth.pending_module', 'auth.pending_remember']);
        }
        if ($challengeToken) {
            Cache::forget('auth:api-mfa:'.hash('sha256', $challengeToken));
        }
    }
}
