<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class GoodsReceipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'purchase_order_id', 'received_by', 'received_at',
        'invoice_reference', 'invoice_amount', 'lines', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'date',
            'invoice_amount' => 'decimal:2',
            'lines' => 'array',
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

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
