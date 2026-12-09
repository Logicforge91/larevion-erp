<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\ExamScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class ExamSchedule extends Model
{
    /** @use HasFactory<ExamScheduleFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'exam_id', 'exam_subject_id', 'exam_date', 'starts_at', 'ends_at',
        'duration_minutes', 'room', 'instructions',
    ];

    protected function casts(): array
    {
        return ['exam_date' => 'date'];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function examSubject(): BelongsTo
    {
        return $this->belongsTo(ExamSubject::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
