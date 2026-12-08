<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorOrderItem extends Model
{
    protected $fillable = ['marketplace_order_id', 'vendor_id', 'vendor_product_id', 'quantity', 'unit_price', 'commission_amount', 'vendor_amount', 'status', 'fulfilled_at'];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'commission_amount' => 'decimal:2', 'vendor_amount' => 'decimal:2', 'fulfilled_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(MarketplaceOrder::class, 'marketplace_order_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'vendor_product_id');
    }
}
