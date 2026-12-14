<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class PurchaseOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'purchase_order_id', 'inventory_item_id', 'quantity', 'quantity_received', 'unit_cost',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'quantity_received' => 'integer',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function pendingQuantity(): int
    {
        return max(0, (int) $this->quantity - (int) $this->quantity_received);
    }

    public function lineTotal(): float
    {
        return round((int) $this->quantity * (float) $this->unit_cost, 2);
    }
}
