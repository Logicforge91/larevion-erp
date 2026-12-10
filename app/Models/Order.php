<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class Order extends Model
{
    protected $hidden = ['delivery_address'];

    protected $fillable = ['tenant_id', 'school_id', 'buyer_user_id', 'cart_id', 'order_number', 'status', 'payment_status', 'currency', 'subtotal_minor', 'discount_minor', 'shipping_minor', 'total_minor', 'delivery_address', 'payment_method', 'payment_reference', 'idempotency_key'];

    protected function casts(): array
    {
        return ['subtotal_minor' => 'integer', 'discount_minor' => 'integer', 'shipping_minor' => 'integer', 'total_minor' => 'integer', 'delivery_address' => 'encrypted'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function vendorOrders(): HasMany
    {
        return $this->hasMany(VendorOrder::class);
    }
}
