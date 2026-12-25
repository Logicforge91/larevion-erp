<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class IntegrationWebhookEvent extends Model
{
    protected $fillable = [
        'tenant_id', 'school_id', 'school_integration_id', 'event_id', 'event_type',
        'signature', 'payload', 'status', 'attempts', 'error_message', 'received_at', 'processed_at',
    ];

    protected function casts(): array
    {
        return ['payload' => 'array', 'attempts' => 'integer', 'received_at' => 'datetime', 'processed_at' => 'datetime'];
    }

    public function integration(): BelongsTo
    {
        return $this->belongsTo(SchoolIntegration::class, 'school_integration_id');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
