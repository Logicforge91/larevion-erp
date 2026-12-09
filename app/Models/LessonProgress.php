<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\LessonProgressFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class LessonProgress extends Model
{
    /** @use HasFactory<LessonProgressFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'course_id', 'lesson_id', 'student_id', 'status', 'progress_percent', 'started_at',
        'completed_at', 'last_accessed_at',
    ];

    protected function casts(): array
    {
        return ['progress_percent' => 'decimal:2', 'started_at' => 'datetime', 'completed_at' => 'datetime', 'last_accessed_at' => 'datetime'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
