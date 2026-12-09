<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $fillable = ['code', 'name', 'description', 'monthly_price', 'annual_price', 'currency', 'trial_days', 'is_active'];

    protected function casts(): array
    {
        return ['monthly_price' => 'integer', 'annual_price' => 'integer', 'trial_days' => 'integer', 'is_active' => 'boolean'];
    }

    public function priceFor(string $interval): int
    {
        return $interval === 'annual' ? $this->annual_price : $this->monthly_price;
    }

    public function features(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

    public function limits(): HasMany
    {
        return $this->hasMany(PlanLimit::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
