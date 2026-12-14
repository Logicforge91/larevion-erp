<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketplaceCommission extends Model
{
    protected $table = 'commissions';

    protected $fillable = ['order_id', 'vendor_order_id', 'order_item_id', 'vendor_id', 'rate', 'gross_minor', 'commission_minor', 'vendor_net_minor', 'status'];

    protected function casts(): array
    {
        return ['rate' => 'decimal:2', 'gross_minor' => 'integer', 'commission_minor' => 'integer', 'vendor_net_minor' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function vendorOrder(): BelongsTo
    {
        return $this->belongsTo(VendorOrder::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
