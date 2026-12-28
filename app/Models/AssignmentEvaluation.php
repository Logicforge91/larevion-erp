<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\AssignmentEvaluationFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string|int|float|null $marks
 * @property string|null $feedback
 * @property string $status
 */
#[ScopedBy([TenantScope::class])]
class AssignmentEvaluation extends Model
{
    /** @use HasFactory<AssignmentEvaluationFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'assignment_id', 'submission_id', 'evaluator_id', 'marks', 'feedback', 'status',
        'evaluated_at', 'published_at', 'metadata',
    ];

    protected function casts(): array
    {
        return ['marks' => 'decimal:2', 'evaluated_at' => 'datetime', 'published_at' => 'datetime', 'metadata' => 'array'];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(AssignmentSubmission::class, 'submission_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }
}
