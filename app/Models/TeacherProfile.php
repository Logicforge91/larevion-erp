<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class TeacherProfile extends Model
{
    protected $fillable = [
        'tenant_id', 'school_id', 'teacher_id', 'employee_number', 'designation', 'employment_type', 'joined_on',
        'phone', 'address', 'bio', 'status', 'metadata',
    ];

    protected function casts(): array
    {
        return ['joined_on' => 'date', 'metadata' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(TeacherQualification::class, 'teacher_id', 'teacher_id');
    }

    public function employmentRecords(): HasMany
    {
        return $this->hasMany(TeacherEmploymentRecord::class, 'teacher_id', 'teacher_id');
    }
}
