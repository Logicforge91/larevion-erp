<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class SubscriptionUsage extends Model
{
    protected $table = 'subscription_usage';

    protected $fillable = ['tenant_id', 'metric', 'quantity', 'period_start'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'period_start' => 'date'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
