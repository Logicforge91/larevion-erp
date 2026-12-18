<?php

namespace App\Jobs;

use App\Models\NotificationDeliveryLog;
use App\Services\NotificationProviderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

class SendNotificationDeliveryJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public readonly int $deliveryLogId)
    {
        $this->onQueue('notifications');
        $this->afterCommit();
    }

    public function handle(NotificationProviderService $provider): void
    {
        $delivery = NotificationDeliveryLog::query()->withoutGlobalScopes()->find($this->deliveryLogId);
        if (! $delivery || $delivery->status === NotificationDeliveryLog::STATUS_SENT) {
            return;
        }

        try {
            $result = $provider->send($delivery);
            $delivery->update([
                'provider' => $result['provider'],
                'provider_message_id' => $result['message_id'],
                'status' => NotificationDeliveryLog::STATUS_SENT,
                'sent_at' => now(),
                'failure_reason' => null,
                'failed_at' => null,
            ]);
        } catch (Throwable $exception) {
            $delivery->update([
                'status' => NotificationDeliveryLog::STATUS_FAILED,
                'failure_reason' => Str::limit($exception->getMessage(), 500),
                'failed_at' => now(),
            ]);

            throw $exception;
        }
    }
}
