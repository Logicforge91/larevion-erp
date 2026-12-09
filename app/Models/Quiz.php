<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\QuizFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class Quiz extends Model
{
    /** @use HasFactory<QuizFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'course_id', 'course_module_id', 'lesson_id', 'created_by', 'published_by', 'title',
        'description', 'status', 'attempts_allowed', 'time_limit_minutes', 'pass_percentage', 'evaluation_policy',
        'show_correct_answers', 'reveal_answers_at', 'published_at', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'attempts_allowed' => 'integer', 'time_limit_minutes' => 'integer', 'pass_percentage' => 'decimal:2',
            'show_correct_answers' => 'boolean', 'reveal_answers_at' => 'datetime', 'published_at' => 'datetime', 'metadata' => 'array',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('sort_order');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }
}
