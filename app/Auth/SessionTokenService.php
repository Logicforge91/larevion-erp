<?php

namespace App\Auth;

use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthenticationAuditService;
use App\Services\ConfigurationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The one session/token strategy and the one logout/revocation mechanism.
 *
 * Web sign-in uses the `web` session guard; the same personal access token
 * issued for the browser session is kept server-side in the session so API
 * calls made with the session cookie carry the same credential. API sign-in
 * (`token channel`) sets the user without a session and returns a bearer
 * token. Both channels issue rows in `personal_access_tokens` through
 * {@see self::issueToken()} and both create/revoke sessions through here —
 * no controller touches `personal_access_tokens` or `sessions` directly.
 */
class SessionTokenService
{
    public function __construct(
        private readonly TenantResolutionService $tenants,
        private readonly AuthenticationAuditService $audit,
        private readonly ConfigurationService $config,
    ) {}

    /**
     * @return array{id: int, plain: string}
     */
    public function issueToken(Request $request, User $user, ?Tenant $tenant = null): array
    {
        $plain = Str::random(64);
        $id = (int) DB::table('personal_access_tokens')->insertGetId([
            'user_id' => $user->getKey(),
            'tenant_id' => ($tenant ?? $this->tenants->forUser($user))?->getKey(),
            'name' => $request->userAgent() ?: 'Session',
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addDays($this->config->tokenTtlDays()),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['id' => $id, 'plain' => $plain];
    }

    public function findToken(string $plainToken): ?object
    {
        return DB::table('personal_access_tokens')
            ->where('token_hash', hash('sha256', $plainToken))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();
    }

    public function touchToken(int $tokenId): void
    {
        // Avoid a write on every authenticated request: only refresh
        // last_used_at when it is missing or stale by more than 5 minutes.
        DB::table('personal_access_tokens')
            ->where('id', $tokenId)
            ->where(fn ($query) => $query->whereNull('last_used_at')->orWhere('last_used_at', '<', now()->subMinutes(5)))
            ->update(['last_used_at' => now()]);
    }

    public function retargetTokenTenant(int $tokenId, int $userId, ?int $tenantId): void
    {
        DB::table('personal_access_tokens')->where('id', $tokenId)->where('user_id', $userId)->update(['tenant_id' => $tenantId]);
    }

    public function establishWebSession(Request $request, User $user, bool $remember = false): void
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $issued = $this->issueToken($request, $user);
        $request->session()->put(['api_token' => $issued['plain'], 'api_token_id' => $issued['id']]);
        $this->afterEstablish($request, $user, 'web');
    }

    /**
     * @return array{id: int, plain: string}
     */
    public function establishApiSession(Request $request, User $user): array
    {
        Auth::setUser($user);
        $issued = $this->issueToken($request, $user);
        $this->afterEstablish($request, $user, 'api');

        return $issued;
    }

    /**
     * Sign out the current session/token only. Other sessions survive.
     */
    public function logout(Request $request): void
    {
        $user = $request->user();
        $tokenId = $request->attributes->get('access_token_id')
            ?? ($request->hasSession() ? $request->session()->get('api_token_id') : null);
        if ($user) {
            $this->audit->record('auth.logout', $user, $request);
        }
        if ($tokenId && $user) {
            $this->revokeTokenById((int) $tokenId, (int) $user->getKey());
        }
        if ($request->hasSession()) {
            Auth::guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    /**
     * Revoke every session and token for the user, then sign out locally.
     */
    public function logoutAll(Request $request): void
    {
        $user = $request->user();
        if ($user) {
            $this->audit->record('auth.logout_all', $user, $request);
            $this->revokeAll($user);
        }
        if ($request->hasSession()) {
            Auth::guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    public function revokeAll(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->getKey())->delete();
        $this->revokeAllTokens($user);
    }

    public function revokeAllTokens(User $user): void
    {
        DB::table('personal_access_tokens')->where('user_id', $user->getKey())->delete();
    }

    public function revokeTokenById(int $tokenId, int $userId): void
    {
        DB::table('personal_access_tokens')->where('id', $tokenId)->where('user_id', $userId)->delete();
    }

    /**
     * Revoke every other session (and token, unless the current token is
     * identified) while keeping the caller's current session alive.
     */
    public function revokeOthers(User $user, ?string $currentSessionId, ?int $currentTokenId = null): void
    {
        DB::table('sessions')->where('user_id', $user->getKey())
            ->when($currentSessionId, fn ($query) => $query->where('id', '!=', $currentSessionId))
            ->delete();
        DB::table('personal_access_tokens')->where('user_id', $user->getKey())
            ->when($currentTokenId, fn ($query) => $query->where('id', '!=', $currentTokenId))
            ->delete();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forUser(User $user): array
    {
        $sessions = DB::table('sessions')->where('user_id', $user->getKey())->orderByDesc('last_activity')->get(['id', 'ip_address', 'user_agent', 'last_activity'])->map(fn (object $session): array => ['id' => $session->id, 'type' => 'session', 'ip_address' => $session->ip_address, 'user_agent' => $session->user_agent, 'last_activity' => $session->last_activity]);
        $tokens = DB::table('personal_access_tokens')->where('user_id', $user->getKey())->orderByDesc('last_used_at')->get(['id', 'name', 'last_used_at', 'expires_at'])->map(fn (object $token): array => ['id' => 'token-'.$token->id, 'type' => 'token', 'name' => $token->name, 'last_activity' => $token->last_used_at, 'expires_at' => $token->expires_at]);

        return $sessions->concat($tokens)->all();
    }

    public function revoke(User $user, string $id): void
    {
        if (str_starts_with($id, 'token-')) {
            DB::table('personal_access_tokens')->where('user_id', $user->getKey())->where('id', substr($id, 6))->delete();

            return;
        }
        DB::table('sessions')->where('user_id', $user->getKey())->where('id', $id)->delete();
    }

    public function recordDevice(Request $request, User $user): void
    {
        $key = hash('sha256', $user->getKey().'|'.(string) $request->userAgent().'|'.$request->ip());
        DB::table('user_devices')->updateOrInsert(['user_id' => $user->getKey(), 'device_key' => $key], ['name' => substr((string) $request->userAgent(), 0, 255), 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'last_seen_at' => now(), 'updated_at' => now(), 'created_at' => now()]);
    }

    private function afterEstablish(Request $request, User $user, string $channel): void
    {
        $user->forceFill(['last_login_at' => now()])->save();
        $this->recordDevice($request, $user);
        $this->audit->record('auth.login.succeeded', $user, $request, ['channel' => $channel]);
    }
}
