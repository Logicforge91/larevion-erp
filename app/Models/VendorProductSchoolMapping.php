<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\VendorProductSchoolMappingFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class VendorProductSchoolMapping extends Model
{
    /** @use HasFactory<VendorProductSchoolMappingFactory> */
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'vendor_product_id',
        'school_id',
        'branch_id',
        'class_eligibility',
        'price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'class_eligibility' => 'array',
            'price' => 'decimal:2',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'vendor_product_id');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
