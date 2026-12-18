<?php

namespace App\Services;

use App\Jobs\SendNotificationDeliveryJob;
use App\Models\NotificationDeliveryLog;
use App\Models\NotificationPreference;
use App\Models\School;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationCenterService
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    /** @return list<string> */
    public function channels(): array
    {
        return NotificationPreference::CHANNELS;
    }

    /** @return list<string> */
    public function categories(): array
    {
        return NotificationPreference::CATEGORIES;
    }

    /**
     * Return the effective preference matrix for a user in the active tenant.
     *
     * @return array<string, array<string, bool>>
     */
    public function preferencesFor(User $user, ?Tenant $tenant = null): array
    {
        $defaults = $this->defaultsFor($user);
        $preferences = array_fill_keys($this->categories(), $defaults);
        $tenantId = $this->tenantId($tenant);

        $records = NotificationPreference::query()
            ->withoutGlobalScopes()
            ->where('user_id', $user->getKey())
            ->where(function ($query) use ($tenantId): void {
                $query->whereNull('tenant_id');
                if ($tenantId !== null) {
                    $query->orWhere('tenant_id', $tenantId);
                }
            })
            ->get();

        foreach ($records->sortBy(fn (NotificationPreference $record): int => $record->tenant_id === null ? 0 : 1) as $record) {
            if (! isset($preferences[$record->category][$record->channel])) {
                continue;
            }

            $isTenantOverride = $tenantId !== null && (int) $record->tenant_id === $tenantId;
            if ($record->tenant_id === null || $isTenantOverride) {
                $preferences[$record->category][$record->channel] = (bool) $record->is_enabled;
            }
        }

        return $preferences;
    }

    /**
     * Persist a complete or partial preference matrix for the active tenant.
     *
     * @param  array<string, array<string, bool|int|string>>  $preferences
     */
    public function updatePreferences(User $user, array $preferences, ?Tenant $tenant = null): void
    {
        $tenantId = $this->tenantId($tenant);

        foreach ($preferences as $category => $channels) {
            if (! in_array($category, $this->categories(), true) || ! is_array($channels)) {
                continue;
            }

            foreach ($channels as $channel => $isEnabled) {
                if (! in_array($channel, $this->channels(), true)) {
                    continue;
                }

                NotificationPreference::query()
                    ->withoutGlobalScopes()
                    ->updateOrCreate(
                        [
                            'tenant_id' => $tenantId,
                            'user_id' => $user->getKey(),
                            'category' => $category,
                            'channel' => $channel,
                        ],
                        ['is_enabled' => filter_var($isEnabled, FILTER_VALIDATE_BOOLEAN)],
                    );
            }
        }
    }

    /**
     * Queue a notification across the channels enabled for its recipient.
     *
     * @param  array<string, mixed>  $payload
     * @param  list<string>|null  $channels
     * @return Collection<int, NotificationDeliveryLog>
     */
    public function send(
        User $recipient,
        string $category,
        array $payload,
        ?array $channels = null,
        ?School $school = null,
        ?Tenant $tenant = null,
    ): Collection {
        abort_unless(in_array($category, $this->categories(), true), 422, 'Unknown notification category.');

        $effectivePreferences = $this->preferencesFor($recipient, $tenant);
        $selectedChannels = collect($channels ?? $this->channels())
            ->filter(fn (mixed $channel): bool => is_string($channel) && in_array($channel, $this->channels(), true))
            ->filter(fn (string $channel): bool => $effectivePreferences[$category][$channel] ?? false)
            ->unique()
            ->values();

        if ($selectedChannels->isEmpty()) {
            return collect();
        }

        $title = trim((string) ($payload['title'] ?? 'Notification'));
        $message = trim((string) ($payload['message'] ?? ''));
        $subject = filled($payload['subject'] ?? null) ? trim((string) $payload['subject']) : $title;
        $tenantId = $this->tenantId($tenant) ?? $school?->tenant_id;
        if ($school && $tenantId !== null) {
            abort_unless((int) $school->tenant_id === $tenantId, 403, 'The notification school is outside the active workspace.');
        }
        $now = now();
        $logs = collect();
        $notificationId = null;

        DB::transaction(function () use (
            $recipient,
            $category,
            $payload,
            $title,
            $message,
            $subject,
            $tenantId,
            $school,
            $now,
            $selectedChannels,
            &$logs,
            &$notificationId,
        ): void {
            if ($selectedChannels->contains('in_app')) {
                $notification = $recipient->notifications()->create([
                    'id' => (string) Str::uuid(),
                    'type' => 'notification_center',
                    'tenant_id' => $tenantId,
                    'data' => [
                        'title' => $title,
                        'message' => $message,
                        'subject' => $subject,
                        'category' => $category,
                        'template_key' => $payload['template_key'] ?? null,
                        'action_url' => $payload['action_url'] ?? null,
                        'action_label' => $payload['action_label'] ?? null,
                        'data' => is_array($payload['data'] ?? null) ? $payload['data'] : [],
                    ],
                    'read_at' => null,
                ]);
                $notificationId = $notification->getKey();
                $logs->push(NotificationDeliveryLog::query()->withoutGlobalScopes()->create([
                    'tenant_id' => $tenantId,
                    'school_id' => $school?->getKey(),
                    'user_id' => $recipient->getKey(),
                    'notification_id' => $notificationId,
                    'channel' => 'in_app',
                    'category' => $category,
                    'template_key' => $payload['template_key'] ?? null,
                    'recipient' => (string) $recipient->getKey(),
                    'subject' => $subject,
                    'message' => $message,
                    'provider' => 'database',
                    'payload' => $payload,
                    'status' => NotificationDeliveryLog::STATUS_SENT,
                    'queued_at' => $now,
                    'sent_at' => $now,
                ]));
            }

            foreach ($selectedChannels->reject(fn (string $channel): bool => $channel === 'in_app') as $channel) {
                $log = NotificationDeliveryLog::query()->withoutGlobalScopes()->create([
                    'tenant_id' => $tenantId,
                    'school_id' => $school?->getKey(),
                    'user_id' => $recipient->getKey(),
                    'notification_id' => $notificationId,
                    'channel' => $channel,
                    'category' => $category,
                    'template_key' => $payload['template_key'] ?? null,
                    'recipient' => $this->recipientAddress($recipient, $channel),
                    'subject' => $subject,
                    'message' => $message,
                    'provider' => $channel === 'email' ? 'mail' : config("services.notifications.{$channel}.driver", 'log'),
                    'payload' => $payload,
                    'status' => NotificationDeliveryLog::STATUS_QUEUED,
                    'queued_at' => $now,
                ]);
                $logs->push($log);
            }
        });

        $logs->filter(fn (NotificationDeliveryLog $log): bool => $log->channel !== 'in_app')
            ->each(fn (NotificationDeliveryLog $log): mixed => SendNotificationDeliveryJob::dispatch($log->getKey(), $tenantId)->afterCommit());

        return $logs;
    }

    /** @return array<string, bool> */
    private function defaultsFor(User $user): array
    {
        return [
            'in_app' => true,
            'email' => (bool) data_get($user->preferences, 'email_notifications', true),
            'sms' => false,
            'whatsapp' => false,
        ];
    }

    private function tenantId(?Tenant $tenant): ?int
    {
        $tenantId = $tenant?->getKey() ?? $this->tenantContext->id();
        $activeTenantId = $this->tenantContext->id();
        if ($activeTenantId !== null && $tenantId !== null) {
            abort_unless($tenantId === $activeTenantId, 403, 'The notification tenant is outside the active workspace.');
        }

        return $tenantId;
    }

    private function recipientAddress(User $recipient, string $channel): ?string
    {
        return match ($channel) {
            'email' => $recipient->email,
            'sms', 'whatsapp' => $recipient->phone,
            default => (string) $recipient->getKey(),
        };
    }
}
