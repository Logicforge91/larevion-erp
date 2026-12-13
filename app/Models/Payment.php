<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ScopedBy([TenantScope::class])]
class Payment extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'branch_id', 'student_id', 'fee_invoice_id', 'payment_gateway_account_id', 'payment_number', 'idempotency_key', 'provider', 'payment_method', 'currency', 'amount_minor', 'status', 'provider_order_id', 'provider_payment_id', 'transaction_reference', 'failure_code', 'failure_message', 'metadata', 'initiated_by', 'confirmed_by', 'initiated_at', 'confirmed_at', 'failed_at'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'metadata' => 'array', 'initiated_at' => 'datetime', 'confirmed_at' => 'datetime', 'failed_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id');
    }

    public function gatewayAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentGatewayAccount::class, 'payment_gateway_account_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(PaymentReceipt::class);
    }

    public function refundRequests(): HasMany
    {
        return $this->hasMany(RefundRequest::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function reconciliations(): HasMany
    {
        return $this->hasMany(PaymentReconciliation::class);
    }

    public function amount(): string
    {
        return Money::fromMinor((int) $this->amount_minor);
    }
}
