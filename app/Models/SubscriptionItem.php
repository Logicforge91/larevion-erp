<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionItem extends Model
{
    protected $fillable = ['subscription_id', 'subscription_invoice_id', 'description', 'quantity', 'unit_amount', 'total_amount'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_amount' => 'integer', 'total_amount' => 'integer'];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id');
    }
}
