<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPayment extends Model
{
    protected $fillable = ['subscription_invoice_id', 'status', 'provider', 'provider_reference', 'currency', 'amount', 'reconciled_by', 'reconciled_at', 'metadata'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'reconciled_at' => 'datetime', 'metadata' => 'array'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id');
    }
}
