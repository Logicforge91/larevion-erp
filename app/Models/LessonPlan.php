<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class LessonPlan extends Model
{
    protected $fillable = [
        'tenant_id', 'school_id', 'academic_year_id', 'academic_class_id', 'academic_section_id', 'subject_id',
        'teacher_id', 'created_by', 'title', 'plan_date', 'week_start', 'week_end', 'objectives', 'activities',
        'resources', 'status', 'metadata',
    ];

    protected function casts(): array
    {
        return ['plan_date' => 'date', 'week_start' => 'date', 'week_end' => 'date', 'metadata' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class);
    }

    public function academicSection(): BelongsTo
    {
        return $this->belongsTo(AcademicSection::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
