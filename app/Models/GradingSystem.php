<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\GradingSystemFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class GradingSystem extends Model
{
    /** @use HasFactory<GradingSystemFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'name', 'code', 'pass_percentage', 'is_default',
    ];

    protected function casts(): array
    {
        return ['pass_percentage' => 'decimal:2', 'is_default' => 'boolean'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function gradeRanges(): HasMany
    {
        return $this->hasMany(GradeRange::class)->orderByDesc('minimum_percentage');
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }
}
