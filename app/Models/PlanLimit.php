<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanLimit extends Model
{
    protected $fillable = ['subscription_plan_id', 'metric', 'quantity', 'overage_unit_amount'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'overage_unit_amount' => 'integer'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }
}
