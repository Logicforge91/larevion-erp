<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;

#[ScopedBy([TenantScope::class])]
class Period extends Model
{
    protected $fillable = ['school_id', 'name', 'period_number', 'starts_at', 'ends_at', 'is_break', 'is_active'];

    protected function casts(): array
    {
        return ['is_break' => 'boolean', 'is_active' => 'boolean'];
    }
}
