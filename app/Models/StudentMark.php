<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\StudentMarkFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class StudentMark extends Model
{
    /** @use HasFactory<StudentMarkFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'exam_id', 'exam_subject_id', 'exam_assessment_id', 'student_id',
        'marks', 'status', 'verification_status', 'remarks', 'entered_by', 'verified_by', 'verified_at',
    ];

    protected function casts(): array
    {
        return ['marks' => 'decimal:2', 'verified_at' => 'datetime'];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function examSubject(): BelongsTo
    {
        return $this->belongsTo(ExamSubject::class);
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(ExamAssessment::class, 'exam_assessment_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
