<?php

namespace App\Http\Middleware;

use App\Auth\AccountStatePolicy;
use App\Auth\SessionTokenService;
use App\Auth\TenantResolutionService;
use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAccessToken
{
    public function __construct(
        private readonly SessionTokenService $sessions,
        private readonly TenantResolutionService $tenants,
        private readonly AccountStatePolicy $accounts,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->bearerToken();
        if ($plainToken) {
            $token = $this->sessions->findToken($plainToken);
            abort_unless($token, 401, 'Unauthenticated.');
            $user = User::withoutGlobalScope(TenantScope::class)->findOrFail($token->user_id);
            abort_unless($this->accounts->isActive($user), 403, 'This account is suspended.');
            Auth::setUser($user);
            if ($token->tenant_id) {
                app(TenantContext::class)->set($this->tenants->forTokenTenant($user, (int) $token->tenant_id));
            }
            $lastUsedAt = $token->last_used_at ?? null;
            if ($lastUsedAt === null || strtotime((string) $lastUsedAt) < time() - 300) {
                $this->sessions->touchToken((int) $token->id);
            }
            $request->attributes->set('access_token_id', $token->id);
        } elseif (! $request->user()) {
            abort(401, 'Unauthenticated.');
        }

        return $next($request);
    }
}
