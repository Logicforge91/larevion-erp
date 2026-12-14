<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class Refund extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'payment_id', 'refund_request_id', 'marketplace_order_id', 'order_return_id', 'order_item_id', 'refund_number', 'amount_minor', 'currency', 'provider', 'provider_refund_id', 'status', 'processed_by', 'processed_at', 'failure_message', 'metadata'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'processed_at' => 'datetime', 'metadata' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(RefundRequest::class, 'refund_request_id');
    }

    public function marketplaceOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'marketplace_order_id');
    }

    public function orderReturn(): BelongsTo
    {
        return $this->belongsTo(OrderReturn::class, 'order_return_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function amount(): string
    {
        return Money::fromMinor((int) $this->amount_minor);
    }
}
