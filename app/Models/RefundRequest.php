<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ScopedBy([TenantScope::class])]
class RefundRequest extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'payment_id', 'amount_minor', 'currency', 'reason', 'status', 'requested_by', 'approved_by', 'rejected_by', 'approved_at', 'rejected_at', 'decision_reason', 'metadata'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'approved_at' => 'datetime', 'rejected_at' => 'datetime', 'metadata' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class);
    }

    public function amount(): string
    {
        return Money::fromMinor((int) $this->amount_minor);
    }
}
