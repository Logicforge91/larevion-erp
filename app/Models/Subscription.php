<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class Subscription extends Model
{
    protected $fillable = ['tenant_id', 'school_id', 'subscription_plan_id', 'pending_plan_id', 'coupon_id', 'billing_interval', 'pending_billing_interval', 'status', 'starts_at', 'trial_ends_at', 'current_period_start', 'current_period_end', 'grace_ends_at', 'cancel_at_period_end', 'suspended_by_billing', 'canceled_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'trial_ends_at' => 'datetime', 'current_period_start' => 'datetime', 'current_period_end' => 'datetime', 'grace_ends_at' => 'datetime', 'cancel_at_period_end' => 'boolean', 'suspended_by_billing' => 'boolean', 'canceled_at' => 'datetime'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function pendingPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'pending_plan_id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(SubscriptionCoupon::class, 'coupon_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SubscriptionItem::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SubscriptionInvoice::class);
    }
}
