<?php

namespace App\Services;

use App\Models\NotificationDeliveryLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class NotificationProviderService
{
    /** @return array{provider: string, message_id: string|null} */
    public function send(NotificationDeliveryLog $delivery): array
    {
        if (blank($delivery->recipient)) {
            throw new RuntimeException("Recipient {$delivery->channel} address is missing.");
        }

        if ($delivery->channel === 'email') {
            Mail::html($delivery->message, function ($message) use ($delivery): void {
                $message->to($delivery->recipient)->subject($delivery->subject ?: config('app.name', 'EduNexa').' notification');
            });

            return ['provider' => 'mail', 'message_id' => null];
        }

        $configuration = (array) config("services.notifications.{$delivery->channel}", []);
        $driver = (string) ($configuration['driver'] ?? 'log');

        if ($driver === 'log') {
            Log::info('Notification delivery recorded by log provider.', [
                'delivery_id' => $delivery->getKey(),
                'channel' => $delivery->channel,
                'recipient' => $delivery->recipient,
            ]);

            return ['provider' => 'log', 'message_id' => null];
        }

        if ($driver !== 'http' || blank($configuration['endpoint'] ?? null)) {
            throw new RuntimeException("Notification provider for {$delivery->channel} is not configured.");
        }

        $request = Http::asJson();
        if (filled($configuration['token'] ?? null)) {
            $request = $request->withToken((string) $configuration['token']);
        }

        $response = $request->post((string) $configuration['endpoint'], [
            'to' => $delivery->recipient,
            'from' => $configuration['from'] ?? null,
            'subject' => $delivery->subject,
            'message' => $delivery->message,
            'channel' => $delivery->channel,
            'metadata' => $delivery->payload ?? [],
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Notification provider returned HTTP '.$response->status().'.');
        }

        return [
            'provider' => $driver,
            'message_id' => $response->json('id') ?? $response->json('message_id'),
        ];
    }
}
