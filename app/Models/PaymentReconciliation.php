<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class PaymentReconciliation extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'payment_id', 'provider', 'external_reference', 'statement_date', 'amount_minor', 'currency', 'status', 'matched_by', 'matched_at', 'notes', 'raw_payload'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'statement_date' => 'date', 'matched_at' => 'datetime', 'raw_payload' => 'array'];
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
