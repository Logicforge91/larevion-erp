<?php

namespace App\Services;

use App\Auth\MfaChallengeService;
use App\Models\User;

/**
 * @deprecated Use App\Auth\MfaChallengeService. Kept as a delegating
 * wrapper for existing callers.
 */
class MfaService
{
    public function __construct(private readonly AuthenticationAuditService $audit) {}

    /**
     * @return list<string>
     */
    public function enable(User $user): array
    {
        return app(MfaChallengeService::class)->enable($user);
    }

    public function verifyRecoveryCode(User $user, string $code): bool
    {
        return app(MfaChallengeService::class)->verifyRecoveryCodeForUser($user, $code);
    }
}
