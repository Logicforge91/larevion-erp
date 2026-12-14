<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Offer extends Model
{
    protected $fillable = ['vendor_id', 'vendor_product_id', 'product_category_id', 'name', 'code', 'discount_type', 'discount_value_minor', 'discount_rate', 'max_uses', 'uses_count', 'starts_at', 'ends_at', 'status'];

    protected function casts(): array
    {
        return ['discount_value_minor' => 'integer', 'discount_rate' => 'decimal:2', 'max_uses' => 'integer', 'uses_count' => 'integer', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'vendor_product_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }
}
