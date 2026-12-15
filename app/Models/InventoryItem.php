<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class InventoryItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'category_id', 'warehouse_id', 'supplier_id', 'sku', 'name', 'unit',
        'unit_cost', 'reorder_level', 'is_active', 'description',
    ];

    protected function casts(): array
    {
        return [
            'unit_cost' => 'decimal:2',
            'reorder_level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(InventoryCategory::class, 'category_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(InventoryWarehouse::class, 'warehouse_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(SchoolAsset::class);
    }

    public function onHand(?int $warehouseId = null): int
    {
        if ($warehouseId === null && array_key_exists('movements_sum_quantity', $this->attributes)) {
            return (int) $this->attributes['movements_sum_quantity'];
        }

        $query = $this->movements();
        if ($warehouseId !== null) {
            $query->where('warehouse_id', $warehouseId);
        }

        return (int) $query->sum('quantity');
    }

    public function isLowStock(): bool
    {
        return $this->onHand() <= (int) $this->reorder_level;
    }

    public function stockValue(): float
    {
        return round($this->onHand() * (float) $this->unit_cost, 2);
    }
}
