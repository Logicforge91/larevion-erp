<?php

namespace App\Services;

use App\Auth\SessionTokenService;
use App\Auth\TenantResolutionService;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * @deprecated Use App\Auth\SessionTokenService / TenantResolutionService.
 * Kept as a delegating wrapper for existing callers.
 */
class AuthService
{
    public function switchTenant(Request $request, Tenant $tenant): void
    {
        app(TenantResolutionService::class)->switchTenant($request, $tenant);
    }

    public function establish(Request $request, User $user, bool $remember = false): void
    {
        $sessions = app(SessionTokenService::class);
        if ($request->hasSession()) {
            $sessions->establishWebSession($request, $user, $remember);
        } else {
            $sessions->establishApiSession($request, $user);
        }
    }
}
