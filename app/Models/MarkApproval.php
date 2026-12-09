<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\MarkApprovalFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class MarkApproval extends Model
{
    /** @use HasFactory<MarkApprovalFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'exam_id', 'exam_subject_id', 'status', 'submitted_by', 'reviewed_by',
        'reviewed_at', 'note',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function examSubject(): BelongsTo
    {
        return $this->belongsTo(ExamSubject::class);
    }
}
