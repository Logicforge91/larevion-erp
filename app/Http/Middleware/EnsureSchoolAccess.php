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
        abort_unless($school && (app(PermissionService::class)->hasPlatformAccess($user) || (int) $user->school_id === (int) $school->getKey()), 403, 'You are not authorized for this school.');
        $tenant = $school->tenant;
        abort_unless($tenant, 404, 'The school tenant could not be resolved.');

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
