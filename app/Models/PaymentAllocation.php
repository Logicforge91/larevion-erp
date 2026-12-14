<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class PaymentAllocation extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'payment_id', 'fee_invoice_id', 'amount_minor', 'allocation_type', 'allocated_by', 'allocated_at', 'metadata'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'allocated_at' => 'datetime', 'metadata' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id');
    }

    public function amount(): string
    {
        return Money::fromMinor((int) $this->amount_minor);
    }
}
