<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Queued email-verification mail. Identical content/signed URL to the
 * framework VerifyEmail notification; the URL is built when the queued
 * job runs, so its expiry window starts at delivery time.
 */
class VerifyEmailNotification extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct()
    {
        $this->afterCommit();
        $this->onQueue('notifications');
    }
}
