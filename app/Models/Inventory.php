<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class Inventory extends Model
{
    protected $fillable = ['vendor_id', 'vendor_product_id', 'product_variant_id', 'warehouse_code', 'quantity_on_hand', 'quantity_reserved', 'reorder_level'];

    protected function casts(): array
    {
        return ['quantity_on_hand' => 'integer', 'quantity_reserved' => 'integer', 'reorder_level' => 'integer'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'vendor_product_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(StockReservation::class);
    }
}
