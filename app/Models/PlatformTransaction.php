<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformTransaction extends Model
{
    protected $fillable = ['tenant_id', 'subscription_invoice_id', 'subscription_payment_id', 'type', 'reference', 'amount', 'currency', 'status', 'provider', 'metadata', 'recorded_by', 'occurred_at'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'metadata' => 'array', 'occurred_at' => 'datetime'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPayment::class, 'subscription_payment_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
