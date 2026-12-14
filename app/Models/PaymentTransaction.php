<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class PaymentTransaction extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'payment_id', 'transaction_type', 'provider', 'provider_transaction_id', 'transaction_reference', 'amount_minor', 'currency', 'status', 'raw_payload', 'processed_at'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'raw_payload' => 'array', 'processed_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function amount(): string
    {
        return Money::fromMinor((int) $this->amount_minor);
    }
}
