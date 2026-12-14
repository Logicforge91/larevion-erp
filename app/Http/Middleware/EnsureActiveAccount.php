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
    public function __construct(
        private readonly AccountStatePolicy $accounts,
        private readonly SessionTokenService $sessions,
        private readonly WorkspaceResolver $workspaces,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ! $this->accounts->isActive($user)) {
            $this->sessions->logout($request);

            return redirect()->to($this->workspaces->loginUrlForRole($user->role))->withErrors(['login' => 'This account has been disabled. Contact your administrator.']);
        }

        return $next($request);
    }
}
