<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class FeeStructureItem extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'fee_structure_id', 'fee_type_id', 'name', 'amount', 'is_optional', 'sort_order', 'metadata'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'is_optional' => 'boolean', 'metadata' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function structure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class, 'fee_structure_id');
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }
}
