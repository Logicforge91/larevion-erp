<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchoolAccess
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $school = $request->route('school');
        $user = $request->user();

        abort_unless($user, 401, 'Authentication is required.');
        $school = $school instanceof School
            ? $school
            : School::withoutGlobalScope(TenantScope::class)->with('tenant')->findOrFail($school);
        $platformAccess = app(PermissionService::class)->hasPlatformAccess($user);
        abort_unless($school && ($platformAccess || (int) $user->school_id === (int) $school->getKey()), 403, 'You are not authorized for this school.');
        $tenant = $school->tenant;
        abort_unless($tenant, 404, 'The school tenant could not be resolved.');

        if (! $platformAccess) {
            abort_unless($tenant->status === 'active', 423, 'This workspace is not active.');
            abort_unless($school->status === 'active', 423, 'This school workspace is not active.');
            abort_unless(
                $user->tenantMemberships()
                    ->withoutGlobalScope(TenantScope::class)
                    ->where('tenant_id', $tenant->getKey())
                    ->where('status', 'active')
                    ->exists(),
                403,
                'You are not an active member of this workspace.',
            );
        }

        $this->context->push();
        $this->context->set($tenant);
        $request->route()->setParameter('school', $school);

        try {
            return $next($request);
        } finally {
            $this->context->restore();
        }
    }
}
