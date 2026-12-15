<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Queued password-reset email. Identical mail content to the framework
 * ResetPassword notification; sent through the `notifications` queue so
 * SMTP latency/failures never block the request (retried with backoff).
 */
class PasswordResetNotification extends ResetPassword implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(#[\SensitiveParameter] $token)
    {
        parent::__construct($token);

        $this->afterCommit();
        $this->onQueue('notifications');
    }
}
