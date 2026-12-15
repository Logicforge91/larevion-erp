<?php

namespace App\Http\Middleware;

use App\Services\SuperAdminService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            $request->user() && app(SuperAdminService::class)->isSuperAdmin($request->user()),
            403,
            'Super Admin access required.',
        );

        return $next($request);
    }
}
