<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $school_id
 * @property int $created_by
 * @property int|null $tenant_id
 * @property string $screen
 * @property string $format
 * @property string $frequency
 * @property array<string, mixed>|null $filters
 * @property CarbonImmutable|Carbon|null $next_run_at
 */
#[Fillable([
    'tenant_id', 'school_id', 'created_by', 'screen', 'format', 'frequency',
    'filters', 'email', 'next_run_at', 'last_run_at', 'is_active',
])]
#[ScopedBy([TenantScope::class])]
class ReportSchedule extends Model
{
    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'next_run_at' => 'datetime',
            'last_run_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
