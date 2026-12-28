<?php

namespace Tests\Feature;

use App\Jobs\SendNotificationDeliveryJob;
use App\Models\NotificationDeliveryLog;
use App\Models\NotificationPreference;
use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\NotificationCenterService;
use App\Services\NotificationProviderService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Notification Tenant',
            'slug' => 'notification-tenant',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Notification School',
            'tenant_id' => $this->tenant->id,
            'slug' => 'notification-school',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);
        $this->user = User::forceCreate([
            'name' => 'Notification User',
            'email' => 'notifications@example.test',
            'phone' => '+94771234567',
            'password' => 'password',
            'role' => 'school_admin',
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'role' => 'school_admin',
            'status' => 'active',
        ]);
    }

    public function test_sends_in_app_and_email_and_records_delivery_logs(): void
    {
        Queue::fake();

        $logs = app(NotificationCenterService::class)->send(
            $this->user,
            'communication',
            [
                'title' => 'School notice',
                'subject' => 'School notice',
                'message' => 'The school will close early today.',
                'template_key' => 'early-close',
            ],
            ['in_app', 'email', 'sms', 'whatsapp'],
            $this->school,
        );

        $this->assertCount(2, $logs);
        $this->assertSame(1, $this->user->fresh()->unreadNotifications()->count());
        $this->assertDatabaseHas('notification_delivery_logs', [
            'user_id' => $this->user->id,
            'channel' => 'in_app',
            'status' => NotificationDeliveryLog::STATUS_SENT,
            'template_key' => 'early-close',
        ]);
        $this->assertDatabaseHas('notification_delivery_logs', [
            'user_id' => $this->user->id,
            'channel' => 'email',
            'status' => NotificationDeliveryLog::STATUS_QUEUED,
        ]);
        Queue::assertPushed(SendNotificationDeliveryJob::class, 1);
    }

    public function test_channel_preferences_can_disable_in_app_and_enable_sms(): void
    {
        Queue::fake();
        foreach (['in_app' => false, 'email' => false, 'sms' => true] as $channel => $isEnabled) {
            NotificationPreference::forceCreate([
                'tenant_id' => $this->tenant->id,
                'user_id' => $this->user->id,
                'category' => 'communication',
                'channel' => $channel,
                'is_enabled' => $isEnabled,
            ]);
        }

        $logs = app(NotificationCenterService::class)->send(
            $this->user,
            'communication',
            ['title' => 'SMS update', 'message' => 'A short message.'],
            ['in_app', 'email', 'sms'],
            $this->school,
        );

        $this->assertCount(1, $logs);
        $this->assertSame(0, $this->user->fresh()->unreadNotifications()->count());
        $this->assertDatabaseHas('notification_delivery_logs', [
            'user_id' => $this->user->id,
            'channel' => 'sms',
            'status' => NotificationDeliveryLog::STATUS_QUEUED,
        ]);
        Queue::assertPushed(SendNotificationDeliveryJob::class, 1);
    }

    public function test_notification_idempotency_key_prevents_duplicate_deliveries_and_jobs(): void
    {
        Queue::fake();
        $service = app(NotificationCenterService::class);
        $payload = [
            'title' => 'Duplicate-safe notice',
            'message' => 'This should be delivered once.',
            'idempotency_key' => 'communication-message-42-user-'.$this->user->id,
        ];

        $first = $service->send($this->user, 'communication', $payload, ['in_app', 'email'], $this->school);
        $second = $service->send($this->user, 'communication', $payload, ['in_app', 'email'], $this->school);

        $this->assertCount(2, $first);
        $this->assertCount(2, $second);
        $this->assertSame($first->pluck('id')->sort()->values()->all(), $second->pluck('id')->sort()->values()->all());
        $this->assertSame(1, $this->user->fresh()->unreadNotifications()->count());
        $this->assertSame(2, NotificationDeliveryLog::withoutGlobalScopes()->where('user_id', $this->user->id)->count());
        Queue::assertPushed(SendNotificationDeliveryJob::class, 1);
    }

    public function test_notification_idempotency_key_rejects_a_different_payload(): void
    {
        $service = app(NotificationCenterService::class);
        $service->send($this->user, 'communication', [
            'title' => 'Original notice',
            'message' => 'Original message.',
            'idempotency_key' => 'communication-message-43-user-'.$this->user->id,
        ], ['in_app'], $this->school);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('The notification idempotency key was already used with a different payload.');
        $service->send($this->user, 'communication', [
            'title' => 'Changed notice',
            'message' => 'Changed message.',
            'idempotency_key' => 'communication-message-43-user-'.$this->user->id,
        ], ['in_app'], $this->school);
    }

    public function test_sms_delivery_job_sends_through_twilio_and_persists_provider_message_id(): void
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
        $delivery = $this->queuedDelivery('sms');

        (new SendNotificationDeliveryJob($delivery->id, $this->tenant->id))
            ->handle(app(NotificationProviderService::class));

        $delivery->refresh();
        $this->assertSame(NotificationDeliveryLog::STATUS_SENT, $delivery->status);
        $this->assertSame('twilio', $delivery->provider);
        $this->assertSame('SM123', $delivery->provider_message_id);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://twilio.test/Messages.json');
    }

    public function test_whatsapp_delivery_job_sends_through_meta_and_persists_provider_message_id(): void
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
        $delivery = $this->queuedDelivery('whatsapp', ['template_parameters' => ['Asha']]);

        (new SendNotificationDeliveryJob($delivery->id, $this->tenant->id))
            ->handle(app(NotificationProviderService::class));

        $delivery->refresh();
        $this->assertSame(NotificationDeliveryLog::STATUS_SENT, $delivery->status);
        $this->assertSame('meta_whatsapp', $delivery->provider);
        $this->assertSame('wamid.123', $delivery->provider_message_id);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://graph.test/messages');
    }

    public function test_api_can_filter_and_change_read_state_and_preferences(): void
    {
        $notification = $this->user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'notification_center',
            'data' => ['title' => 'Unread notice', 'message' => 'Please review this.'],
            'read_at' => null,
        ]);

        $this->actingAs($this->user)
            ->getJson('/api/v1/notifications?status=unread')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Unread notice')
            ->assertJsonPath('meta.unread_count', 1);

        $this->actingAs($this->user)
            ->postJson('/api/v1/notifications/'.$notification->id.'/read')
            ->assertOk()
            ->assertJsonPath('data.read_at', fn ($value): bool => $value !== null);

        $this->actingAs($this->user)
            ->patchJson('/api/v1/notifications/preferences', [
                'notification_preferences' => [
                    'communication' => ['email' => false, 'sms' => true],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.preferences.communication.email', false)
            ->assertJsonPath('data.preferences.communication.sms', true);

        $this->assertDatabaseHas('notification_preferences', [
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'category' => 'communication',
            'channel' => 'sms',
            'is_enabled' => 1,
        ]);

    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function queuedDelivery(string $channel, array $payload = []): NotificationDeliveryLog
    {
        return NotificationDeliveryLog::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'school_id' => $this->school->id,
            'user_id' => $this->user->id,
            'channel' => $channel,
            'category' => 'communication',
            'recipient' => $this->user->phone,
            'subject' => 'Provider test',
            'message' => 'Provider integration test',
            'payload' => $payload,
            'status' => NotificationDeliveryLog::STATUS_QUEUED,
            'queued_at' => now(),
        ]);
    }
}
