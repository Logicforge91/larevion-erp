<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
