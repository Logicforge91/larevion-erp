<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class Subject extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'code', 'name', 'type', 'maximum_marks', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(SubjectAllocation::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
