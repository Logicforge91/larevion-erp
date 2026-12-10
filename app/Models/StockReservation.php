<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

#[ScopedBy([TenantScope::class])]
class StockReservation extends Model
{
    protected $fillable = ['inventory_id', 'cart_id', 'order_id', 'reservation_key', 'quantity', 'status', 'expires_at'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'expires_at' => 'datetime'];
    }

    public function inventory(): BelongsTo { return $this->belongsTo(Inventory::class); }

    public function cart(): BelongsTo { return $this->belongsTo(Cart::class); }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
