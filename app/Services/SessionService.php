<?php

namespace App\Services;

use App\Auth\SessionTokenService;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * @deprecated Use App\Auth\SessionTokenService. Kept as a delegating
 * wrapper for existing callers; revokeOthers() retains its historical
 * semantics (every token revoked) when called through this class.
 */
class SessionService
{
    public function recordDevice(Request $request, User $user): void
    {
        app(SessionTokenService::class)->recordDevice($request, $user);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function for(User $user): array
    {
        return app(SessionTokenService::class)->forUser($user);
    }

    public function revoke(User $user, string $id): void
    {
        app(SessionTokenService::class)->revoke($user, $id);
    }

    public function revokeOthers(User $user, ?string $currentSession): void
    {
        app(SessionTokenService::class)->revokeOthers($user, $currentSession);
    }
}
