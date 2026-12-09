<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\QuestionOptionFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class QuestionOption extends Model
{
    /** @use HasFactory<QuestionOptionFactory> */
    use HasFactory;

    protected $fillable = ['tenant_id', 'school_id', 'question_id', 'option_text', 'sort_order', 'is_correct'];

    protected $hidden = ['is_correct'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_correct' => 'boolean'];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
