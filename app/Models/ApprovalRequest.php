<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\ApprovalRequestFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[ScopedBy([TenantScope::class])]
class ApprovalRequest extends Model
{
    /** @use HasFactory<ApprovalRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'approval_workflow_id', 'current_stage_id', 'tenant_id', 'school_id', 'requested_by', 'subject_type', 'subject_id',
        'status', 'context', 'submitted_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return ['context' => 'array', 'submitted_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'approval_workflow_id')->withoutGlobalScopes();
    }

    public function currentStage(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflowStage::class, 'current_stage_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by')->withoutGlobalScopes();
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function actions(): HasMany
    {
        return $this->hasMany(ApprovalAction::class);
    }
}
