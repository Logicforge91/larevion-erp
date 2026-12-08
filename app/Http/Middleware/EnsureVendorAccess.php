<?php

namespace App\Http\Middleware;

use App\Models\Vendor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVendorAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user, 401);

        $vendor = Vendor::query()->whereBelongsTo($user)->first();
        abort_unless($vendor && $user->role === 'vendor', 403, 'Vendor workspace access is required.');
        $request->attributes->set('vendor', $vendor);

        return $next($request);
    }
}
