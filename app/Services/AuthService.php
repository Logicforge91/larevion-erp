<?php

namespace App\Services;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuthService
{
    public function switchTenant(Request $request, Tenant $tenant): void
    {
        abort_unless(
            $request->user()->tenantMemberships()
                ->withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('status', 'active')
                ->exists(),
            403,
            'You are not a member of this tenant.',
        );
        abort_unless($tenant->status === 'active', 423, 'This tenant is not active.');
        app(TenantContext::class)->set($tenant);
        if ($request->hasSession()) {
            $request->session()->put('tenant_id', $tenant->id);
        }
        if ($request->attributes->get('access_token_id')) {
            DB::table('personal_access_tokens')->where('user_id', $request->user()->id)->where('id', $request->attributes->get('access_token_id'))->update(['tenant_id' => $tenant->id]);
        }
        app(AuthenticationAuditService::class)->record('auth.tenant.switched', $request->user(), $request, ['tenant_id' => $tenant->id]);
    }

    public function establish(Request $request, User $user, bool $remember = false): void
    {
        if ($request->hasSession()) {
            Auth::login($user, $remember);
            $request->session()->regenerate();
            $this->issueBrowserToken($request, $user);
        } else {
            Auth::setUser($user);
        }
        $user->forceFill(['last_login_at' => now()])->save();
        app(SessionService::class)->recordDevice($request, $user);
        app(AuthenticationAuditService::class)->record('auth.login.succeeded', $user, $request, ['channel' => $request->hasSession() ? 'web' : 'api']);
    }

    private function issueBrowserToken(Request $request, User $user): void
    {
        $plainToken = Str::random(64);
        $tenantId = $user->school()
            ->withoutGlobalScope(TenantScope::class)
            ->value('tenant_id');

        $tokenId = DB::table('personal_access_tokens')->insertGetId([
            'user_id' => $user->getKey(),
            'tenant_id' => $tenantId,
            'name' => $request->userAgent() ?: 'Browser session',
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addDays(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $request->session()->put([
            'api_token' => $plainToken,
            'api_token_id' => $tokenId,
        ]);
    }
}
