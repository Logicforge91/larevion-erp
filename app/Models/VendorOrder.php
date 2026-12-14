<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorOrder extends Model
{
    protected $fillable = ['order_id', 'vendor_id', 'sub_order_number', 'status', 'subtotal_minor', 'commission_minor', 'vendor_total_minor', 'fulfilled_at'];

    protected function casts(): array
    {
        return ['subtotal_minor' => 'integer', 'commission_minor' => 'integer', 'vendor_total_minor' => 'integer', 'fulfilled_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class);
    }
}
