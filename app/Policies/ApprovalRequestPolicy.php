<?php

namespace App\Policies;

use App\Models\ApprovalRequest;
use App\Models\User;
use App\Services\ApprovalWorkflowService;
use App\Services\PermissionService;

class ApprovalRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return app(PermissionService::class)->allowsAnyScope($user, 'approvals.view');
    }

    public function view(User $user, ApprovalRequest $approvalRequest): bool
    {
        return app(ApprovalWorkflowService::class)->canView($user, $approvalRequest);
    }

    public function create(User $user): bool
    {
        return app(PermissionService::class)->allowsAnyScope($user, 'approvals.submit');
    }

    public function update(User $user, ApprovalRequest $approvalRequest): bool
    {
        return app(ApprovalWorkflowService::class)->canAct($user, $approvalRequest)
            || ($approvalRequest->requested_by !== null && (int) $approvalRequest->requested_by === (int) $user->getKey());
    }

    public function delete(User $user, ApprovalRequest $approvalRequest): bool
    {
        return $approvalRequest->requested_by !== null && (int) $approvalRequest->requested_by === (int) $user->getKey();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, ApprovalRequest $approvalRequest): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, ApprovalRequest $approvalRequest): bool
    {
        return false;
    }
}
