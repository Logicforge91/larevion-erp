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

    protected $fillable = ['vendor_id', 'category_id', 'sku', 'name', 'category', 'description', 'price', 'cost', 'stock_quantity', 'low_stock_threshold', 'status', 'approval_status', 'approved_by', 'approved_at', 'published_at', 'is_school_eligible'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'cost' => 'decimal:2', 'is_school_eligible' => 'boolean', 'approved_at' => 'datetime', 'published_at' => 'datetime'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function categoryRecord(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function inventories(): HasMany
    {
        return $this->hasMany(Inventory::class);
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
