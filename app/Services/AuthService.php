<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthService
{
    public function switchTenant(Request $request, Tenant $tenant): void
    {
        abort_unless($request->user()->tenantMemberships()->where('tenant_id', $tenant->id)->where('status', 'active')->exists(), 403, 'You are not a member of this tenant.');
        abort_unless($tenant->status === 'active', 423, 'This tenant is not active.');
        app(TenantContext::class)->set($tenant);
        if ($request->hasSession()) {
            $request->session()->put('tenant_id', $tenant->id);
        }
        if ($request->attributes->get('access_token_id')) {
            DB::table('personal_access_tokens')->where('user_id', $request->user()->id)->where('id', $request->attributes->get('access_token_id'))->update(['tenant_id' => $tenant->id]);
        }
    }

    public function establish(Request $request, User $user, bool $remember = false): void
    {
        if ($request->hasSession()) {
            Auth::login($user, $remember);
            $request->session()->regenerate();
        } else {
            Auth::setUser($user);
        }
        $user->forceFill(['last_login_at' => now()])->save();
        app(SessionService::class)->recordDevice($request, $user);
    }
}
