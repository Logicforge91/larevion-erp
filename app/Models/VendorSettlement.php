<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorSettlement extends Model
{
    protected $fillable = ['vendor_id', 'settlement_number', 'period_starts_on', 'period_ends_on', 'gross_minor', 'commission_minor', 'net_minor', 'status', 'paid_at', 'paid_by'];

    protected function casts(): array
    {
        return ['period_starts_on' => 'date', 'period_ends_on' => 'date', 'gross_minor' => 'integer', 'commission_minor' => 'integer', 'net_minor' => 'integer', 'paid_at' => 'datetime'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SettlementItem::class);
    }
}
