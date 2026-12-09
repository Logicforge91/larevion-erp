<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\StudentResultFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ScopedBy([TenantScope::class])]
class StudentResult extends Model
{
    /** @use HasFactory<StudentResultFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'exam_id', 'student_id', 'academic_year_id', 'status', 'result_status',
        'total_marks', 'maximum_marks', 'percentage', 'gpa', 'grade', 'revision', 'calculated_at',
        'approved_by', 'published_by', 'approved_at', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'total_marks' => 'decimal:2', 'maximum_marks' => 'decimal:2', 'percentage' => 'decimal:2',
            'gpa' => 'decimal:2', 'calculated_at' => 'datetime', 'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ResultItem::class);
    }

    public function reportCard(): HasOne
    {
        return $this->hasOne(ReportCard::class);
    }

    public function revaluationRequests(): HasMany
    {
        return $this->hasMany(RevaluationRequest::class);
    }
}
