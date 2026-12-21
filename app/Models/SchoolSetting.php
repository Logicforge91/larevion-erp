<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ScopedBy([TenantScope::class])]
class SchoolSetting extends Model
{
    use BelongsToSchool;
    use HasFactory;

    protected $fillable = ['school_id', 'key', 'value', 'is_sensitive'];

    protected function casts(): array
    {
        return ['value' => 'array', 'is_sensitive' => 'boolean'];
    }
}
