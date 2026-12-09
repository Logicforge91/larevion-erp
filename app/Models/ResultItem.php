<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\ResultItemFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class ResultItem extends Model
{
    /** @use HasFactory<ResultItemFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'student_result_id', 'exam_subject_id', 'subject_id', 'marks',
        'maximum_marks', 'percentage', 'grade_point', 'grade', 'result_status', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'marks' => 'decimal:2', 'maximum_marks' => 'decimal:2', 'percentage' => 'decimal:2',
            'grade_point' => 'decimal:2',
        ];
    }

    public function studentResult(): BelongsTo
    {
        return $this->belongsTo(StudentResult::class);
    }

    public function examSubject(): BelongsTo
    {
        return $this->belongsTo(ExamSubject::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
