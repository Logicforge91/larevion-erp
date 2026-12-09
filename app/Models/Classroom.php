<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ScopedBy([TenantScope::class])]
class Classroom extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'name', 'code', 'capacity', 'building', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
