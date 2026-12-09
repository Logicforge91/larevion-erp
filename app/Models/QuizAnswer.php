<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\QuizAnswerFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class QuizAnswer extends Model
{
    /** @use HasFactory<QuizAnswerFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'quiz_attempt_id', 'question_id', 'selected_option_id', 'answer_text', 'marks_awarded',
        'is_correct', 'evaluation_status', 'feedback',
    ];

    protected $hidden = ['is_correct', 'marks_awarded'];

    protected function casts(): array
    {
        return ['marks_awarded' => 'decimal:2', 'is_correct' => 'boolean'];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(QuizAttempt::class, 'quiz_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(QuestionOption::class, 'selected_option_id');
    }
}
