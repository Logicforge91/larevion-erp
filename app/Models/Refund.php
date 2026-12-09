<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ScopedBy([TenantScope::class])]
class Refund extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'payment_id', 'refund_request_id', 'refund_number', 'amount_minor', 'currency', 'provider', 'provider_refund_id', 'status', 'processed_by', 'processed_at', 'failure_message', 'metadata'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'processed_at' => 'datetime', 'metadata' => 'array'];
    }

    public function school(): BelongsTo { return $this->belongsTo(School::class); }

    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }

    public function request(): BelongsTo { return $this->belongsTo(RefundRequest::class, 'refund_request_id'); }

    public function amount(): string { return Money::fromMinor((int) $this->amount_minor); }
}
