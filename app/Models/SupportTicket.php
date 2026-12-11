<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class SupportTicket extends Model
{
    protected $fillable = ['tenant_id', 'school_id', 'requester_id', 'assignee_id', 'subject', 'description', 'category', 'priority', 'status', 'metadata', 'last_reply_at', 'closed_at'];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'last_reply_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }
}
