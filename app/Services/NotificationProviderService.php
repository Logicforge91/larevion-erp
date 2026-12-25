<?php

namespace App\Services;

use App\Models\NotificationDeliveryLog;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class NotificationProviderService
{
    /** @return array{provider: string, message_id: string|null} */
    public function send(NotificationDeliveryLog $delivery): array
    {
        $recipient = (string) $delivery->getAttribute('recipient');
        $channel = (string) $delivery->getAttribute('channel');
        $message = (string) $delivery->getAttribute('message');

        if (blank($recipient)) {
            throw new RuntimeException("Recipient {$channel} address is missing.");
        }

        if ($channel === 'email') {
            Mail::html($message, function ($mailMessage) use ($delivery, $recipient): void {
                $subject = (string) $delivery->getAttribute('subject');
                $mailMessage->to($recipient)->subject($subject !== '' ? $subject : config('app.name', 'EduNexa').' notification');
            });

            return ['provider' => 'mail', 'message_id' => null];
        }

        $configuration = (array) config("services.notifications.{$channel}", []);
        $driver = (string) ($configuration['driver'] ?? 'log');

        if ($driver === 'log') {
            if (app()->environment('production') && ! (bool) config('services.notifications.allow_log_driver', false)) {
                throw new RuntimeException("Notification provider for {$channel} is configured with the log driver in production.");
            }

            Log::info('Notification delivery recorded by log provider.', [
                'delivery_id' => $delivery->getKey(),
                'channel' => $channel,
                'recipient' => $recipient,
            ]);

            return ['provider' => 'log', 'message_id' => null];
        }

        return match ($driver) {
            'twilio' => $this->sendWithTwilio($delivery, $configuration, $recipient, $message),
            'meta', 'meta_whatsapp', 'whatsapp_cloud' => $this->sendWithMetaWhatsApp($delivery, $configuration),
            'http' => $this->sendWithGenericHttp($delivery, $configuration, $channel, $recipient, $message),
            default => throw new RuntimeException("Notification provider for {$channel} is not configured.")
        };
    }

    /**
     * @param  array<string, mixed>  $configuration
     * @return array{provider: string, message_id: string|null}
     */
    private function sendWithTwilio(NotificationDeliveryLog $delivery, array $configuration, string $recipient, string $message): array
    {
        $accountSid = trim((string) ($configuration['account_sid'] ?? ''));
        $authToken = trim((string) ($configuration['auth_token'] ?? ''));
        $from = trim((string) ($configuration['from'] ?? ''));
        $messagingServiceSid = trim((string) ($configuration['messaging_service_sid'] ?? ''));

        if ($accountSid === '' || $authToken === '' || ($from === '' && $messagingServiceSid === '')) {
            throw new RuntimeException('Twilio SMS requires TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN, and TWILIO_FROM or TWILIO_MESSAGING_SERVICE_SID.');
        }

        $endpoint = trim((string) ($configuration['endpoint'] ?? ''));
        if ($endpoint === '') {
            $endpoint = "https://api.twilio.com/2010-04-01/Accounts/{$accountSid}/Messages.json";
        }

        $payload = [
            'To' => $recipient,
            'Body' => $message,
        ];
        if ($messagingServiceSid !== '') {
            $payload['MessagingServiceSid'] = $messagingServiceSid;
        } else {
            $payload['From'] = $from;
        }
        if (filled($configuration['status_callback'] ?? null)) {
            $payload['StatusCallback'] = (string) $configuration['status_callback'];
        }

        $response = $this->httpRequest()
            ->withBasicAuth($accountSid, $authToken)
            ->asForm()
            ->post($endpoint, $payload);

        $this->assertSuccessfulResponse($response, 'Twilio SMS');
        $messageId = $response->json('sid');
        if (! is_string($messageId) || $messageId === '') {
            throw new RuntimeException('Twilio SMS response did not include a message id.');
        }

        return ['provider' => 'twilio', 'message_id' => $messageId];
    }

    /**
     * @param  array<string, mixed>  $configuration
     * @return array{provider: string, message_id: string|null}
     */
    private function sendWithMetaWhatsApp(NotificationDeliveryLog $delivery, array $configuration): array
    {
        $token = trim((string) ($configuration['token'] ?? ''));
        $phoneNumberId = trim((string) ($configuration['phone_number_id'] ?? ''));
        $apiVersion = trim((string) ($configuration['api_version'] ?? ''));

        if ($token === '' || $phoneNumberId === '' || $apiVersion === '') {
            throw new RuntimeException('Meta WhatsApp requires WHATSAPP_ACCESS_TOKEN, WHATSAPP_PHONE_NUMBER_ID, and WHATSAPP_API_VERSION.');
        }

        $endpoint = trim((string) ($configuration['endpoint'] ?? ''));
        if ($endpoint === '') {
            $endpoint = 'https://graph.facebook.com/'.trim($apiVersion, '/').'/'.$phoneNumberId.'/messages';
        }

        $response = $this->httpRequest()
            ->withToken($token)
            ->asJson()
            ->post($endpoint, $this->metaWhatsAppPayload($delivery, $configuration));

        $this->assertSuccessfulResponse($response, 'Meta WhatsApp');
        $messageId = $response->json('messages.0.id');
        if (! is_string($messageId) || $messageId === '') {
            throw new RuntimeException('Meta WhatsApp response did not include a message id.');
        }

        return ['provider' => 'meta_whatsapp', 'message_id' => $messageId];
    }

    /**
     * @param  array<string, mixed>  $configuration
     * @return array<string, mixed>
     */
    private function metaWhatsAppPayload(NotificationDeliveryLog $delivery, array $configuration): array
    {
        $templateName = trim((string) ($configuration['template_name'] ?? ''));
        $templateParameters = data_get($delivery->getAttribute('payload'), 'template_parameters', []);

        if ($templateName !== '' && is_array($templateParameters)) {
            return [
                'messaging_product' => 'whatsapp',
                'to' => (string) $delivery->getAttribute('recipient'),
                'type' => 'template',
                'template' => [
                    'name' => $templateName,
                    'language' => ['code' => (string) ($configuration['template_language'] ?? 'en_US')],
                    'components' => [[
                        'type' => 'body',
                        'parameters' => array_map(
                            fn (mixed $parameter): array => ['type' => 'text', 'text' => (string) $parameter],
                            array_values($templateParameters),
                        ),
                    ]],
                ],
            ];
        }

        return [
            'messaging_product' => 'whatsapp',
            'to' => (string) $delivery->getAttribute('recipient'),
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body' => (string) $delivery->getAttribute('message'),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $configuration
     * @return array{provider: string, message_id: string|null}
     */
    private function sendWithGenericHttp(NotificationDeliveryLog $delivery, array $configuration, string $channel, string $recipient, string $message): array
    {
        if (blank($configuration['endpoint'] ?? null)) {
            throw new RuntimeException("Notification provider for {$channel} is not configured.");
        }

        $request = $this->httpRequest()->asJson();
        if (filled($configuration['token'] ?? null)) {
            $request = $request->withToken((string) $configuration['token']);
        }

        $response = $request->post((string) $configuration['endpoint'], [
            'to' => $recipient,
            'from' => $configuration['from'] ?? null,
            'subject' => $delivery->getAttribute('subject'),
            'message' => $message,
            'channel' => $channel,
            'metadata' => $delivery->getAttribute('payload') ?? [],
        ]);

        $this->assertSuccessfulResponse($response, 'Notification provider');

        return [
            'provider' => 'http',
            'message_id' => $response->json('id') ?? $response->json('message_id'),
        ];
    }

    private function httpRequest(): PendingRequest
    {
        return Http::timeout((int) config('api.http.timeout', 10))
            ->connectTimeout((int) config('api.http.connect_timeout', 3));
    }

    private function assertSuccessfulResponse(Response $response, string $provider): void
    {
        if ($response->successful()) {
            return;
        }

        throw new RuntimeException($provider.' returned HTTP '.$response->status().'.');
    }
}
