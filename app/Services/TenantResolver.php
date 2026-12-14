<?php

namespace App\Services;

use App\Auth\TenantResolutionService;
use App\Models\Tenant;
use Illuminate\Http\Request;

/**
 * @deprecated Use App\Auth\TenantResolutionService. Kept as a delegating
 * wrapper for existing callers.
 */
class TenantResolver
{
    public function resolve(Request $request): ?Tenant
    {
        return app(TenantResolutionService::class)->resolveFromHost($request);
    }
}
