<?php

namespace App\Models;

use Database\Factories\VendorProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorProduct extends Model
{
    /** @use HasFactory<VendorProductFactory> */
    use HasFactory;

    protected $fillable = ['vendor_id', 'sku', 'name', 'category', 'description', 'price', 'cost', 'stock_quantity', 'low_stock_threshold', 'status', 'is_school_eligible'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'cost' => 'decimal:2', 'is_school_eligible' => 'boolean'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(VendorOrderItem::class);
    }

    public function schoolMappings(): HasMany
    {
        return $this->hasMany(VendorProductSchoolMapping::class, 'vendor_product_id');
    }

    public function inventoryAdjustments(): HasMany
    {
        return $this->hasMany(InventoryAdjustment::class);
    }
}
