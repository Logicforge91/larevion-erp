<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\AssignmentSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ScopedBy([TenantScope::class])]
class AssignmentSubmission extends Model
{
    /** @use HasFactory<AssignmentSubmissionFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'assignment_id', 'student_id', 'content', 'status', 'attempt', 'is_late',
        'submitted_at', 'late_reason', 'metadata',
    ];

    protected function casts(): array
    {
        return ['is_late' => 'boolean', 'submitted_at' => 'datetime', 'metadata' => 'array'];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(AssignmentAttachment::class, 'submission_id');
    }

    public function evaluation(): HasOne
    {
        return $this->hasOne(AssignmentEvaluation::class, 'submission_id');
    }
}
