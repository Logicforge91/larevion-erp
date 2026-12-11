<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $fillable = ['vendor_order_id', 'carrier', 'tracking_number', 'status', 'shipped_at', 'delivered_at', 'metadata'];

    protected function casts(): array
    {
        return ['shipped_at' => 'datetime', 'delivered_at' => 'datetime', 'metadata' => 'array'];
    }

    public function vendorOrder(): BelongsTo { return $this->belongsTo(VendorOrder::class); }
}
