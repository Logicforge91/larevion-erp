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
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, SessionTokenService $sessions, TenantResolutionService $tenants, AccountStatePolicy $accounts): Response
    {
        $plainToken = $request->bearerToken();
        if ($plainToken) {
            $token = $sessions->findToken($plainToken);
            abort_unless($token, 401, 'Unauthenticated.');
            $user = User::withoutGlobalScope(TenantScope::class)->findOrFail($token->user_id);
            abort_unless($accounts->isActive($user), 403, 'This account is suspended.');
            Auth::setUser($user);
            if ($token->tenant_id) {
                app(TenantContext::class)->set($tenants->forTokenTenant($user, (int) $token->tenant_id));
            }
            $sessions->touchToken((int) $token->id);
            $request->attributes->set('access_token_id', $token->id);
        } elseif (! $request->user()) {
            abort(401, 'Unauthenticated.');
        }

        return $next($request);
    }
}
