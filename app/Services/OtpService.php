<?php

namespace App\Services;

use App\Auth\MfaChallengeService;
use App\Models\User;

/**
 * @deprecated Use App\Auth\MfaChallengeService. Kept as a delegating
 * wrapper for existing callers.
 */
class OtpService
{
    public function send(User $user): void
    {
        app(MfaChallengeService::class)->sendOtp($user);
    }

    public function verify(User $user, string $code): bool
    {
        return app(MfaChallengeService::class)->verifyOtpForUser($user, $code);
    }
}
