<?php

namespace App\Http\Middleware;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAccessToken
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->bearerToken();
        if ($plainToken) {
            $token = DB::table('personal_access_tokens')->where('token_hash', hash('sha256', $plainToken))->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->first();
            abort_unless($token, 401, 'Unauthenticated.');
            $user = User::withoutGlobalScope(TenantScope::class)->findOrFail($token->user_id);
            abort_unless($user->is_active, 403, 'This account is suspended.');
            Auth::setUser($user);
            if ($token->tenant_id) {
                if ($user->role !== 'super_admin') {
                    abort_unless(
                        $user->tenantMemberships()->withoutGlobalScope(TenantScope::class)->where('tenant_id', $token->tenant_id)->where('status', 'active')->exists(),
                        403,
                        'This session is no longer active for the selected workspace.',
                    );
                }
                app(TenantContext::class)->set(Tenant::query()->findOrFail($token->tenant_id));
            }
            DB::table('personal_access_tokens')->where('id', $token->id)->update(['last_used_at' => now()]);
            $request->attributes->set('access_token_id', $token->id);
        } elseif (! $request->user()) {
            abort(401, 'Unauthenticated.');
        }

        return $next($request);
    }
}
