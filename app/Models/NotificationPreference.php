<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\NotificationPreferenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'user_id', 'category', 'channel', 'is_enabled'])]
#[ScopedBy([TenantScope::class])]
class NotificationPreference extends Model
{
    /** @use HasFactory<NotificationPreferenceFactory> */
    use HasFactory;

    /** @var list<string> */
    public const CHANNELS = ['in_app', 'email', 'sms', 'whatsapp'];

    /** @var list<string> */
    public const CATEGORIES = ['general', 'communication', 'approval', 'security', 'billing', 'academic', 'attendance'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
