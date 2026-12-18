<?php

namespace App\Models;

use Database\Factories\ApprovalWorkflowStageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalWorkflowStage extends Model
{
    /** @use HasFactory<ApprovalWorkflowStageFactory> */
    use HasFactory;

    protected $fillable = [
        'approval_workflow_id', 'name', 'position', 'approver_type', 'approver_value', 'minimum_approvals', 'sla_hours', 'conditions',
    ];

    protected function casts(): array
    {
        return ['conditions' => 'array'];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'approval_workflow_id')->withoutGlobalScopes();
    }

    public function requests(): HasMany
    {
        return $this->hasMany(ApprovalRequest::class, 'current_stage_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(ApprovalAction::class, 'approval_workflow_stage_id');
    }
}
