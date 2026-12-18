<?php

namespace App\Models;

use Database\Factories\ApprovalActionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalAction extends Model
{
    /** @use HasFactory<ApprovalActionFactory> */
    use HasFactory;

    protected $fillable = [
        'approval_request_id', 'approval_workflow_stage_id', 'actor_id', 'action', 'comment', 'metadata', 'acted_at',
    ];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'acted_at' => 'datetime'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class, 'approval_request_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflowStage::class, 'approval_workflow_stage_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id')->withoutGlobalScopes();
    }
}
