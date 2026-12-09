<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\ExamSubjectFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class ExamSubject extends Model
{
    /** @use HasFactory<ExamSubjectFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'exam_id', 'subject_id', 'academic_class_id', 'academic_section_id',
        'maximum_marks', 'minimum_marks', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['maximum_marks' => 'decimal:2', 'minimum_marks' => 'decimal:2'];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class);
    }

    public function academicSection(): BelongsTo
    {
        return $this->belongsTo(AcademicSection::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(ExamAssessment::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(StudentMark::class);
    }

    public function resultItems(): HasMany
    {
        return $this->hasMany(ResultItem::class);
    }
}
