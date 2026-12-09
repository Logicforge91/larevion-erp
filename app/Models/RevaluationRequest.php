<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\RevaluationRequestFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class RevaluationRequest extends Model
{
    /** @use HasFactory<RevaluationRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'exam_id', 'student_id', 'student_result_id', 'result_item_id',
        'reason', 'requested_marks', 'status', 'requested_by', 'reviewed_by', 'reviewed_at', 'resolution_note',
    ];

    protected function casts(): array
    {
        return ['requested_marks' => 'decimal:2', 'reviewed_at' => 'datetime'];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function studentResult(): BelongsTo
    {
        return $this->belongsTo(StudentResult::class);
    }

    public function resultItem(): BelongsTo
    {
        return $this->belongsTo(ResultItem::class);
    }
}
