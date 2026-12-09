<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;

#[ScopedBy([TenantScope::class])]
class TimetableTemplate extends Model
{
    protected $fillable = ['school_id', 'name', 'configuration', 'is_active'];

    protected function casts(): array
    {
        return ['configuration' => 'array', 'is_active' => 'boolean'];
    }
}
