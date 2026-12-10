<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ! $user->is_active) {
            $loginRoute = data_get(
                collect(config('portals.modules', []))->first(fn (array $module): bool => ($module['role'] ?? null) === $user->role),
                'login_route',
                'login',
            );
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->to(route($loginRoute, [], false))->withErrors(['email' => 'This account has been disabled. Contact your administrator.']);
        }

        return $next($request);
    }
}
