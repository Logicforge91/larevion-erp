<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory;

    protected $fillable = ['tenant_id', 'school_id', 'quiz_id', 'question_bank_id', 'question_type', 'prompt', 'marks', 'sort_order', 'evaluation_mode', 'answer_key'];

    protected $hidden = ['answer_key'];

    protected function casts(): array
    {
        return ['marks' => 'decimal:2', 'sort_order' => 'integer', 'answer_key' => 'array'];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function questionBank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class);
    }
}
