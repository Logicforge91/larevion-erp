<?php

namespace App\Services;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LoginAction
{
    public function __construct(private readonly AuthenticationAuditService $audit) {}

    public function attempt(Request $request, string $login, string $password, ?string $schoolSlug = null): array
    {
        $user = $this->verifyCredentials($request, $login, $password, $schoolSlug);

        if ($user->mfa_enabled) {
            app(OtpService::class)->send($user);
            $this->audit->record('auth.mfa.challenge_sent', $user, $request);
            $result = ['mfa_required' => true];
            if ($request->hasSession()) {
                $request->session()->put('auth.pending_user_id', $user->id);
            } else {
                $challengeToken = Str::random(64);
                Cache::put('auth:api-mfa:'.hash('sha256', $challengeToken), $user->id, now()->addMinutes(5));
                $result['challenge_token'] = $challengeToken;
            }

            return $result;
        }

        if ($request->hasSession()) {
            Auth::login($user);
            $request->session()->regenerate();
        }
        $user->forceFill(['last_login_at' => now()])->save();
        app(SessionService::class)->recordDevice($request, $user);
        $plainToken = Str::random(64);
        $tenantId = $user->school()->withoutGlobalScope(TenantScope::class)->value('tenant_id');
        DB::table('personal_access_tokens')->insert(['user_id' => $user->id, 'tenant_id' => $tenantId, 'name' => $request->userAgent() ?: 'API session', 'token_hash' => hash('sha256', $plainToken), 'expires_at' => now()->addDays(30), 'created_at' => now(), 'updated_at' => now()]);
        $this->audit->record('auth.login.succeeded', $user, $request, ['channel' => $request->hasSession() ? 'web' : 'api']);

        return ['user' => $user, 'token' => $plainToken];
    }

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
        abort_if($recentFailures >= 10, 429, 'Too many unsuccessful login attempts. Try again later.');

        $userQuery = User::withoutGlobalScope(TenantScope::class)
            ->where(fn ($query) => $query->whereRaw('LOWER(email) = ?', [$normalizedLogin])->orWhereRaw('LOWER(username) = ?', [$normalizedLogin]))
            ->when($normalizedSchoolSlug !== '', fn ($query) => $query->whereHas('school', fn ($schoolQuery) => $schoolQuery
                ->withoutGlobalScope(TenantScope::class)
                ->whereRaw('LOWER(slug) = ?', [$normalizedSchoolSlug])
                ->where('status', 'active')));
        $user = $userQuery->first();
        $valid = $user && $user->is_active && Hash::check($password, $user->password);

        DB::table('login_attempts')->insert([
            'login' => $normalizedLogin,
            'ip_address' => $request->ip(),
            'successful' => (bool) $valid,
            'created_at' => now(),
        ]);
        if (! $valid) {
            $this->audit->record('auth.login.failed', $user, $request, ['login' => $normalizedLogin]);
        }
        abort_unless($valid, 422, 'The supplied credentials are invalid.');
        abort_if(config('auth.require_email_verification') && ! $user->hasVerifiedEmail(), 403, 'Verify your email address before signing in.');
        $this->audit->record('auth.login.credentials_verified', $user, $request, ['login' => $normalizedLogin]);

        return $user;
    }
}
