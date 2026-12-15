<?php

namespace App\Auth;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\AuthenticationAuditService;
use App\Services\ConfigurationService;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The one tenant-resolution mechanism.
 *
 * Precedence for an authenticated request (see
 * {@see self::resolveForAuthenticatedRequest()}):
 *  1. tenant already bound to this request (bearer-session tenant or an
 *     outer middleware), via TenantContext;
 *  2. tenant explicitly selected in the web session (`tenant_id`), when the
 *     user is an active member of an active tenant;
 *  3. verified custom domain / `<slug>.<app-host>` subdomain of the request;
 *  4. the tenant of the user's assigned school;
 *  5. the user's first active tenant membership.
 *
 * Platform administrators without any of the above resolve to no tenant.
 */
class TenantResolutionService
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly ConfigurationService $config
    ) {}

    public function resolveFromHost(Request $request): ?Tenant
    {
        $host = strtolower(rtrim($request->getHost(), '.'));
        $domain = TenantDomain::withoutGlobalScope(TenantScope::class)
            ->with('tenant')
            ->where('domain', $host)
            ->whereNotNull('verified_at')
            ->first();

        if ($domain?->tenant) {
            return $domain->tenant;
        }

        $baseHost = $this->config->baseHost();
        $suffix = '.'.$baseHost;
        if (! str_ends_with($host, $suffix)) {
            return null;
        }

        $slug = substr($host, 0, -strlen($suffix));
        if (! $slug || str_contains($slug, '.')) {
            return null;
        }

        return Tenant::query()
            ->where('slug', $slug)
            ->whereHas('domains', fn ($query) => $query
                ->withoutGlobalScope(TenantScope::class)
                ->where('domain', $host)
                ->whereNotNull('verified_at'))
            ->first();
    }

    public function forUser(User $user): ?Tenant
    {
        return $this->tenantForSchoolId($user->school_id) ?? $this->firstActiveMembershipTenant($user);
    }

    public function resolveForAuthenticatedRequest(Request $request): ?Tenant
    {
        if ($tenant = $this->context->get()) {
            return $tenant;
        }

        $user = $request->user();

        if ($user && $request->hasSession() && $request->session()->has('tenant_id')) {
            $selected = Tenant::query()->find($request->session()->get('tenant_id'));
            if ($selected && $selected->status === 'active' && $this->isActiveMember($user, (int) $selected->getKey())) {
                return $selected;
            }
        }

        if ($tenant = $this->resolveFromHost($request)) {
            return $tenant;
        }

        return $user ? $this->forUser($user) : null;
    }

    public function tenantIdForUser(User $user): ?int
    {
        $tenantId = $this->context->id() ?? $this->forUser($user)?->getKey();

        return $tenantId !== null ? (int) $tenantId : null;
    }

    public function isActiveMember(User $user, int $tenantId): bool
    {
        return $user->tenantMemberships()
            ->withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->exists();
    }

    /**
     * Tenant bound to a bearer token. The token's tenant was resolved at
     * sign-in by this same service, so it is accepted when the user is an
     * active member of it or when it is the tenant of the user's assigned
     * school (the web session path accepts the same school assignment).
     * Platform administrators are exempt.
     */
    public function forTokenTenant(User $user, int $tenantId): Tenant
    {
        $tenant = Tenant::query()->findOrFail($tenantId);
        if (! app(PermissionService::class)->hasPlatformAccess($user)) {
            abort_unless(
                $this->isActiveMember($user, $tenantId) || $this->tenantForSchoolId($user->school_id)?->is($tenant),
                403,
                'This session is no longer active for the selected workspace.',
            );
        }

        return $tenant;
    }

    public function switchTenant(Request $request, Tenant $tenant): void
    {
        $user = $request->user();
        abort_unless($user && $this->isActiveMember($user, (int) $tenant->getKey()), 403, 'You are not a member of this tenant.');
        abort_unless($tenant->status === 'active', 423, 'This tenant is not active.');

        $this->context->set($tenant);
        if ($request->hasSession()) {
            $request->session()->put('tenant_id', $tenant->getKey());
            if ($sessionTokenId = $request->session()->get('api_token_id')) {
                app(SessionTokenService::class)->retargetTokenTenant((int) $sessionTokenId, (int) $user->getKey(), (int) $tenant->getKey());
            }
        }
        if ($tokenId = $request->attributes->get('access_token_id')) {
            app(SessionTokenService::class)->retargetTokenTenant((int) $tokenId, (int) $user->getKey(), (int) $tenant->getKey());
        }
        app(AuthenticationAuditService::class)->record('auth.tenant.switched', $user, $request, ['tenant_id' => $tenant->getKey()]);
    }

    private function tenantForSchoolId(mixed $schoolId): ?Tenant
    {
        if (! $schoolId) {
            return null;
        }

        $tenantId = DB::table('schools')->where('id', $schoolId)->value('tenant_id');

        return $tenantId ? Tenant::query()->find($tenantId) : null;
    }

    private function firstActiveMembershipTenant(User $user): ?Tenant
    {
        $tenantId = $user->tenantMemberships()
            ->withoutGlobalScope(TenantScope::class)
            ->where('status', 'active')
            ->orderBy('id')
            ->value('tenant_id');

        if (! $tenantId) {
            return null;
        }

        $tenant = Tenant::query()->find($tenantId);

        return ($tenant && $tenant->status === 'active') ? $tenant : null;
    }
}
