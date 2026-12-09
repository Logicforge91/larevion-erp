<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;

#[ScopedBy([TenantScope::class])]
class AttendancePolicy extends Model
{
    protected $fillable = ['tenant_id', 'school_id', 'working_days', 'holidays', 'late_after', 'early_before', 'late_counts_as_present', 'half_day_credit'];

    protected function casts(): array
    {
        return ['working_days' => 'array', 'holidays' => 'array', 'late_counts_as_present' => 'boolean', 'half_day_credit' => 'float'];
    }
}
