<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class MarketplaceOrder extends Model
{
    protected $hidden = ['delivery_address'];

    protected $fillable = ['school_id', 'buyer_user_id', 'order_number', 'status', 'subtotal', 'total', 'delivery_address', 'payment_method'];

    protected function casts(): array
    {
        return ['subtotal' => 'decimal:2', 'total' => 'decimal:2', 'delivery_address' => 'encrypted'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(VendorOrderItem::class);
    }
}
