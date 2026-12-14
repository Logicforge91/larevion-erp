<?php

namespace App\Http\Middleware;

use App\Auth\AccountStatePolicy;
use App\Auth\SessionTokenService;
use App\Auth\WorkspaceResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, AccountStatePolicy $accounts, SessionTokenService $sessions, WorkspaceResolver $workspaces): Response
    {
        $user = $request->user();
        if ($user && ! $accounts->isActive($user)) {
            $sessions->logout($request);

            return redirect()->to($workspaces->loginUrlForRole($user->role))->withErrors(['login' => 'This account has been disabled. Contact your administrator.']);
        }

        return $next($request);
    }
}
