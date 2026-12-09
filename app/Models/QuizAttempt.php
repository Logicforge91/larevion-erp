<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\QuizAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class QuizAttempt extends Model
{
    /** @use HasFactory<QuizAttemptFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'quiz_id', 'student_id', 'attempt_number', 'status', 'started_at', 'submitted_at',
        'evaluated_at', 'score', 'percentage', 'passed', 'feedback', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer', 'started_at' => 'datetime', 'submitted_at' => 'datetime', 'evaluated_at' => 'datetime',
            'score' => 'decimal:2', 'percentage' => 'decimal:2', 'passed' => 'boolean', 'metadata' => 'array',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class);
    }
}
