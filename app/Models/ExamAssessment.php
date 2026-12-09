<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\ExamAssessmentFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class ExamAssessment extends Model
{
    /** @use HasFactory<ExamAssessmentFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'exam_id', 'exam_subject_id', 'name', 'code', 'assessment_type',
        'maximum_marks', 'minimum_marks', 'weightage', 'is_required', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'maximum_marks' => 'decimal:2', 'minimum_marks' => 'decimal:2', 'weightage' => 'decimal:2',
            'is_required' => 'boolean',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function examSubject(): BelongsTo
    {
        return $this->belongsTo(ExamSubject::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(StudentMark::class);
    }
}
