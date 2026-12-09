<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'course_id', 'course_module_id', 'title', 'description', 'content', 'lesson_type',
        'media_path', 'media_url', 'media_processing_status', 'sort_order', 'duration_minutes', 'status', 'published_at', 'metadata',
    ];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'duration_minutes' => 'integer', 'published_at' => 'datetime', 'metadata' => 'array'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }
}
