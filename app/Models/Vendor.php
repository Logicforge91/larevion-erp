<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\VendorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    /** @use HasFactory<VendorFactory> */
    use HasFactory;

    protected $hidden = ['bank_account_number'];

    protected $fillable = ['user_id', 'business_name', 'slug', 'email', 'phone', 'address', 'tax_id', 'bank_name', 'bank_account_holder', 'bank_account_number', 'bank_routing_code', 'commission_rate', 'status'];

    protected function casts(): array
    {
        return ['commission_rate' => 'decimal:2', 'bank_account_number' => 'encrypted'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(TenantScope::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(VendorProduct::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VendorDocument::class);
    }

    public function schoolAssignments(): HasMany
    {
        return $this->hasMany(VendorSchoolAssignment::class);
    }

    public function productSchoolMappings(): HasMany
    {
        return $this->hasMany(VendorProductSchoolMapping::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(VendorOrderItem::class);
    }

    public function vendorOrders(): HasMany
    {
        return $this->hasMany(VendorOrder::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(MarketplaceCommission::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(VendorSettlement::class);
    }

    public function inventoryAdjustments(): HasMany
    {
        return $this->hasMany(InventoryAdjustment::class);
    }
}
