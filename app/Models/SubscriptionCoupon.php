<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionCoupon extends Model
{
    protected $fillable = ['code', 'discount_type', 'discount_amount', 'max_redemptions', 'redemptions', 'starts_at', 'expires_at', 'is_active'];

    protected function casts(): array
    {
        return ['discount_amount' => 'integer', 'max_redemptions' => 'integer', 'redemptions' => 'integer', 'starts_at' => 'datetime', 'expires_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'coupon_id');
    }
}
