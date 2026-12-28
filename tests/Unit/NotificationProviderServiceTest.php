<?php

namespace Tests\Unit;

use App\Models\NotificationDeliveryLog;
use App\Services\NotificationProviderService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class NotificationProviderServiceTest extends TestCase
{
    public function test_twilio_sends_an_authenticated_form_request_and_returns_the_message_id(): void
    {
        config([
            'services.notifications.sms.driver' => 'twilio',
            'services.notifications.sms.account_sid' => 'AC123',
            'services.notifications.sms.auth_token' => 'secret-token',
            'services.notifications.sms.from' => '+15550000000',
            'services.notifications.sms.endpoint' => 'https://twilio.test/Messages.json',
        ]);
        Http::fake([
            'https://twilio.test/Messages.json' => Http::response(['sid' => 'SM123'], 201),
        ]);

        $result = app(NotificationProviderService::class)->send($this->delivery('sms'));

        $this->assertSame(['provider' => 'twilio', 'message_id' => 'SM123'], $result);
        Http::assertSent(function (Request $request): bool {
            $data = $request->data();

            return $request->url() === 'https://twilio.test/Messages.json'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('AC123:secret-token'))
                && $data['To'] === '+94771234567'
                && $data['From'] === '+15550000000'
                && $data['Body'] === 'Provider integration test';
        });
    }

    public function test_meta_whatsapp_sends_a_template_message_and_returns_the_message_id(): void
    {
        config([
            'services.notifications.whatsapp.driver' => 'meta_whatsapp',
            'services.notifications.whatsapp.token' => 'meta-token',
            'services.notifications.whatsapp.phone_number_id' => '987654',
            'services.notifications.whatsapp.api_version' => 'v21.0',
            'services.notifications.whatsapp.endpoint' => 'https://graph.test/messages',
            'services.notifications.whatsapp.template_name' => 'school_notice',
            'services.notifications.whatsapp.template_language' => 'en_US',
        ]);
        Http::fake([
            'https://graph.test/messages' => Http::response(['messages' => [['id' => 'wamid.123']]], 200),
        ]);

        $delivery = $this->delivery('whatsapp');
        $delivery->payload = ['template_parameters' => ['Asha', 'tomorrow']];

        $result = app(NotificationProviderService::class)->send($delivery);

        $this->assertSame(['provider' => 'meta_whatsapp', 'message_id' => 'wamid.123'], $result);
        Http::assertSent(function (Request $request): bool {
            $data = $request->data();

            return $request->url() === 'https://graph.test/messages'
                && $request->hasHeader('Authorization', 'Bearer meta-token')
                && $data['messaging_product'] === 'whatsapp'
                && $data['type'] === 'template'
                && $data['template']['name'] === 'school_notice'
                && $data['template']['components'][0]['parameters'][1]['text'] === 'tomorrow';
        });
    }

    public function test_provider_failure_is_returned_as_a_delivery_error(): void
    {
        config([
            'services.notifications.sms.driver' => 'twilio',
            'services.notifications.sms.account_sid' => 'AC123',
            'services.notifications.sms.auth_token' => 'secret-token',
            'services.notifications.sms.from' => '+15550000000',
            'services.notifications.sms.endpoint' => 'https://twilio.test/Messages.json',
        ]);
        Http::fake([
            'https://twilio.test/Messages.json' => Http::response(['message' => 'rejected'], 400),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Twilio SMS returned HTTP 400.');

        app(NotificationProviderService::class)->send($this->delivery('sms'));
    }

    public function test_production_does_not_treat_log_driver_as_a_successful_delivery(): void
    {
        config([
            'services.notifications.allow_log_driver' => false,
            'services.notifications.sms.driver' => 'log',
        ]);
        app()->detectEnvironment(fn (): string => 'production');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('configured with the log driver in production');

        app(NotificationProviderService::class)->send($this->delivery('sms'));
    }

    private function delivery(string $channel): NotificationDeliveryLog
    {
        return new NotificationDeliveryLog([
            'channel' => $channel,
            'recipient' => '+94771234567',
            'subject' => 'Provider test',
            'message' => 'Provider integration test',
            'payload' => [],
        ]);
    }
}
