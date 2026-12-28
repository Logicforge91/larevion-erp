<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Factories\NotificationDeliveryLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property int|null $school_id
 * @property int|null $user_id
 * @property string|null $notification_id
 * @property string|null $idempotency_key
 * @property string $channel
 * @property string $category
 * @property string|null $template_key
 * @property string|null $recipient
 * @property string|null $subject
 * @property string $message
 * @property string|null $provider
 * @property string|null $provider_message_id
 * @property array<string, mixed>|null $payload
 * @property string $status
 * @property string|null $failure_reason
 * @property CarbonImmutable|Carbon|null $queued_at
 * @property CarbonImmutable|Carbon|null $sent_at
 * @property CarbonImmutable|Carbon|null $failed_at
 * @property CarbonImmutable|Carbon $created_at
 * @property CarbonImmutable|Carbon $updated_at
 * @property-read User|null $user
 */
#[Fillable([
    'tenant_id', 'school_id', 'user_id', 'notification_id', 'idempotency_key', 'channel', 'category', 'template_key',
    'recipient', 'subject', 'message', 'provider', 'provider_message_id', 'payload', 'status',
    'failure_reason', 'queued_at', 'sent_at', 'failed_at',
])]
#[ScopedBy([TenantScope::class])]
class NotificationDeliveryLog extends Model
{
    /** @use HasFactory<NotificationDeliveryLogFactory> */
    use HasFactory;

    public const STATUS_QUEUED = 'queued';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_QUEUED, self::STATUS_SENT, self::STATUS_FAILED];

    /** @var list<string> */
    public const CHANNELS = ['in_app', 'email', 'sms', 'whatsapp'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
