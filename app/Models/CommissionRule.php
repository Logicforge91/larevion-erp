<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionRule extends Model
{
    protected $fillable = ['name', 'vendor_id', 'category', 'rate', 'priority', 'status', 'starts_at', 'ends_at', 'metadata'];

    protected function casts(): array
    {
        return ['rate' => 'decimal:2', 'priority' => 'integer', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'metadata' => 'array'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
