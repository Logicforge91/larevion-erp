<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class TenantUsage extends Model
{
    protected $table = 'tenant_usage';

    protected $fillable = ['tenant_id', 'metric', 'quantity', 'period_start'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'quantity' => 'integer'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
