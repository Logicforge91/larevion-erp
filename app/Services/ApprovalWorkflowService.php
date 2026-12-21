<?php

namespace App\Services;

use App\Auth\TenantResolutionService;
use App\Models\AdmissionApplication;
use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStage;
use App\Models\Expense;
use App\Models\LeaveApplication;
use App\Models\RefundRequest;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Models\UserRole;
use App\Models\Vendor;
use App\Notifications\ApprovalRequestNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class ApprovalWorkflowService
{
    /** @var array<string, class-string<Model>> */
    private const SUBJECTS = [
        'admissions' => AdmissionApplication::class,
        'expenses' => Expense::class,
        'vendors' => Vendor::class,
        'schools' => School::class,
        'refunds' => RefundRequest::class,
        'leave' => LeaveApplication::class,
    ];

    /** @var list<string> */
    private const ACTIONS = ['approve', 'reject', 'return', 'cancel'];

    public function __construct(
        private readonly AuditActivityService $activities,
        private readonly PermissionService $permissions,
        private readonly TenantResolutionService $tenants,
    ) {}

    /** @return list<string> */
    public function modules(): array
    {
        return array_keys(self::SUBJECTS);
    }

    /** @return array<string, string> */
    public function moduleLabels(): array
    {
        return [
            'admissions' => 'Admissions',
            'expenses' => 'Expenses',
            'vendors' => 'Vendors',
            'schools' => 'Schools',
            'refunds' => 'Refunds',
            'leave' => 'Leave requests',
        ];
    }

    /** @return list<string> */
    public function actions(): array
    {
        return self::ACTIONS;
    }

    public function subjectForModule(string $module, int $id): Model
    {
        $subjectClass = self::SUBJECTS[$module] ?? null;
        if ($subjectClass === null) {
            throw ValidationException::withMessages(['module' => 'This approval module is not supported.']);
        }

        return $subjectClass::withoutGlobalScopes()->findOrFail($id);
    }

    public function submit(string $module, Model $subject, User $requester, array $context = []): ApprovalRequest
    {
        $this->assertSubject($module, $subject);
        [$tenantId, $schoolId] = $this->scopeFor($subject, $requester);
        $this->assertSubjectAccess($requester, $tenantId, $schoolId);
        $workflow = $this->workflowFor($module, $tenantId, $schoolId, $subject, $context);

        if ($workflow === null) {
            throw ValidationException::withMessages([
                'workflow' => 'No active approval workflow is configured for this request type.',
            ]);
        }

        $stages = $workflow->stages()->get();
        if ($stages->isEmpty()) {
            throw ValidationException::withMessages([
                'workflow' => 'The selected approval workflow has no approval stages.',
            ]);
        }

        $approvalRequest = DB::transaction(function () use ($module, $subject, $requester, $context, $workflow, $stages, $tenantId, $schoolId): ApprovalRequest {
            $alreadyPending = ApprovalRequest::withoutGlobalScopes()
                ->where('subject_type', $subject->getMorphClass())
                ->where('subject_id', $subject->getKey())
                ->where('tenant_id', $tenantId)
                ->whereIn('status', ['pending', 'returned'])
                ->lockForUpdate()
                ->exists();

            if ($alreadyPending) {
                throw ValidationException::withMessages([
                    'subject' => 'This record already has an active approval request.',
                ]);
            }

            $approvalRequest = ApprovalRequest::withoutGlobalScopes()->create([
                'approval_workflow_id' => $workflow->getKey(),
                'current_stage_id' => $stages->first()->getKey(),
                'tenant_id' => $tenantId,
                'school_id' => $schoolId,
                'requested_by' => $requester->getKey(),
                'subject_type' => $subject->getMorphClass(),
                'subject_id' => $subject->getKey(),
                'status' => 'pending',
                'context' => ['module' => $module, ...$context],
                'submitted_at' => now(),
            ]);

            $this->activities->record(
                $requester->getKey(),
                'approval.submitted',
                $approvalRequest,
                ['module' => $module, 'workflow_id' => $workflow->getKey(), 'subject_id' => $subject->getKey()],
                $schoolId,
                $tenantId,
            );

            return $approvalRequest;
        });

        $approvalRequest->load(['workflow', 'currentStage', 'requester', 'subject']);
        $this->notifyStageApprovers($approvalRequest, 'submitted');

        return $approvalRequest;
    }

    public function act(ApprovalRequest $approvalRequest, User $actor, string $action, ?string $comment = null): ApprovalRequest
    {
        if (! in_array($action, self::ACTIONS, true)) {
            throw ValidationException::withMessages(['action' => 'This approval action is not supported.']);
        }
        $this->assertRequestTenantAccess($approvalRequest, $actor);

        $updated = DB::transaction(function () use ($approvalRequest, $actor, $action, $comment): ApprovalRequest {
            /** @var ApprovalRequest $locked */
            $lockedQuery = ApprovalRequest::withoutGlobalScopes()->lockForUpdate()->whereKey($approvalRequest->getKey());
            if (! $this->permissions->hasPlatformAccess($actor)) {
                $lockedQuery->where('tenant_id', $this->tenants->tenantIdForUser($actor));
            }
            $locked = $lockedQuery->firstOrFail();
            $locked->load(['currentStage', 'workflow', 'requester', 'subject']);

            if ($locked->status !== 'pending' || ! $locked->currentStage) {
                throw ValidationException::withMessages(['approval' => 'This approval request is no longer awaiting action.']);
            }

            $canCancel = $action === 'cancel'
                && (($locked->requested_by !== null && (int) $locked->requested_by === (int) $actor->getKey()) || $this->permissions->hasPlatformAccess($actor));
            if (! $canCancel && ! $this->canAct($actor, $locked)) {
                abort(403, 'You are not an approver for the current workflow stage.');
            }

            $stage = $locked->currentStage;
            if ($action === 'approve' && $locked->actions()->where('approval_workflow_stage_id', $stage->getKey())->where('actor_id', $actor->getKey())->where('action', 'approve')->exists()) {
                throw ValidationException::withMessages(['approval' => 'You have already approved this stage.']);
            }

            $locked->actions()->create([
                'approval_workflow_stage_id' => $stage->getKey(),
                'actor_id' => $actor->getKey(),
                'action' => $action,
                'comment' => $comment,
                'metadata' => ['stage_position' => $stage->position],
                'acted_at' => now(),
            ]);

            if ($action === 'approve') {
                $approvals = $locked->actions()
                    ->where('approval_workflow_stage_id', $stage->getKey())
                    ->where('action', 'approve')
                    ->distinct('actor_id')
                    ->count('actor_id');
                if ($approvals >= max(1, (int) $stage->minimum_approvals)) {
                    $nextStage = $locked->workflow->stages()->where('position', '>', $stage->position)->first();
                    $locked->current_stage_id = $nextStage?->getKey();
                    if ($nextStage === null) {
                        $locked->status = 'approved';
                        $locked->completed_at = now();
                    }
                }
            } elseif ($action === 'reject') {
                $locked->status = 'rejected';
                $locked->completed_at = now();
            } elseif ($action === 'return') {
                $locked->status = 'returned';
                $locked->completed_at = now();
            } elseif ($action === 'cancel') {
                $locked->status = 'cancelled';
                $locked->completed_at = now();
            }

            $locked->save();
            $this->activities->record(
                $actor->getKey(),
                'approval.'.$action,
                $locked,
                ['stage_id' => $stage->getKey(), 'stage_position' => $stage->position, 'comment' => $comment],
                $locked->school_id,
                $locked->tenant_id,
            );

            return $locked->load(['workflow', 'currentStage', 'requester', 'subject', 'actions.actor']);
        });

        if ($updated->status === 'pending') {
            $this->notifyStageApprovers($updated, 'stage_changed');
        } elseif ($updated->requester) {
            Notification::send($updated->requester, new ApprovalRequestNotification($updated, $updated->status));
        }

        return $updated;
    }

    public function resubmit(ApprovalRequest $approvalRequest, User $requester): ApprovalRequest
    {
        $this->assertRequestTenantAccess($approvalRequest, $requester);

        $updated = DB::transaction(function () use ($approvalRequest, $requester): ApprovalRequest {
            /** @var ApprovalRequest $locked */
            $lockedQuery = ApprovalRequest::withoutGlobalScopes()->lockForUpdate()->whereKey($approvalRequest->getKey());
            if (! $this->permissions->hasPlatformAccess($requester)) {
                $lockedQuery->where('tenant_id', $this->tenants->tenantIdForUser($requester));
            }
            $locked = $lockedQuery->firstOrFail();
            abort_unless($locked->status === 'returned', 422, 'Only returned approval requests can be resubmitted.');
            abort_unless((int) $locked->requested_by === (int) $requester->getKey(), 403, 'Only the requester can resubmit this approval request.');
            abort_unless($locked->current_stage_id !== null, 422, 'This request has no workflow stage to resume.');

            $locked->update(['status' => 'pending', 'completed_at' => null, 'submitted_at' => now()]);
            $locked->actions()->create([
                'approval_workflow_stage_id' => $locked->current_stage_id,
                'actor_id' => $requester->getKey(),
                'action' => 'resubmit',
                'metadata' => [],
                'acted_at' => now(),
            ]);
            $this->activities->record($requester->getKey(), 'approval.resubmitted', $locked, [], $locked->school_id, $locked->tenant_id);

            return $locked->load(['workflow', 'currentStage', 'requester', 'subject']);
        });
        $this->notifyStageApprovers($updated, 'stage_changed');

        return $updated;
    }

    public function canAct(User $actor, ApprovalRequest $approvalRequest): bool
    {
        if ($approvalRequest->status !== 'pending' || ! $approvalRequest->currentStage) {
            return false;
        }
        if ($approvalRequest->requested_by !== null && (int) $approvalRequest->requested_by === (int) $actor->getKey()) {
            return false;
        }
        if ($this->permissions->hasPlatformAccess($actor)) {
            return true;
        }

        return $this->approversForStage($approvalRequest->currentStage, $approvalRequest)->contains('id', $actor->getKey());
    }

    public function canView(User $viewer, ApprovalRequest $approvalRequest): bool
    {
        if ($this->permissions->hasPlatformAccess($viewer)) {
            return true;
        }
        if ($approvalRequest->requested_by !== null && (int) $approvalRequest->requested_by === (int) $viewer->getKey()) {
            return true;
        }

        return $approvalRequest->currentStage !== null && $this->approversForStage($approvalRequest->currentStage, $approvalRequest)->contains('id', $viewer->getKey());
    }

    /** @return Collection<int, ApprovalRequest> */
    public function pendingFor(User $user): Collection
    {
        $query = ApprovalRequest::withoutGlobalScopes()->with(['workflow', 'currentStage', 'requester', 'subject'])->where('status', 'pending');
        if (! $this->permissions->hasPlatformAccess($user)) {
            $tenantId = $this->tenants->tenantIdForUser($user);
            $query->where('tenant_id', $tenantId ?? 0)->where(function (Builder $scope) use ($user): void {
                $scope->where('requested_by', $user->getKey())
                    ->orWhere('school_id', $user->school_id);
            });
        }

        return $query->latest('submitted_at')->limit(250)->get()->filter(fn (ApprovalRequest $request): bool => $this->canView($user, $request))->values();
    }

    public function workflowFor(string $module, ?int $tenantId, ?int $schoolId, ?Model $subject = null, array $context = []): ?ApprovalWorkflow
    {
        if (! array_key_exists($module, self::SUBJECTS)) {
            return null;
        }

        return ApprovalWorkflow::withoutGlobalScopes()
            ->with('stages')
            ->where('module', $module)
            ->where('is_active', true)
            ->where(function (Builder $query) use ($tenantId, $schoolId): void {
                $query->where(function (Builder $global): void {
                    $global->whereNull('tenant_id')->whereNull('school_id');
                })->orWhere(function (Builder $scoped) use ($tenantId, $schoolId): void {
                    $scoped->where('tenant_id', $tenantId)
                        ->where(function (Builder $school) use ($schoolId): void {
                            $school->whereNull('school_id')->orWhere('school_id', $schoolId);
                        });
                });
            })
            ->get()
            ->filter(fn (ApprovalWorkflow $workflow): bool => $subject === null || $this->matchesConditions($workflow->conditions ?? [], $subject, $context))
            ->sortByDesc(fn (ApprovalWorkflow $workflow): int => ($workflow->tenant_id === null ? 0 : 10) + ($workflow->school_id === null ? 0 : 1))
            ->first();
    }

    /** @return Collection<int, User> */
    public function approversForStage(ApprovalWorkflowStage $stage, ApprovalRequest $approvalRequest): Collection
    {
        $query = $this->scopedUsers($approvalRequest);
        $type = strtolower($stage->approver_type);
        $value = (string) $stage->approver_value;

        if ($type === 'user') {
            $query->whereKey((int) $value);
        } elseif ($type === 'role') {
            $roleUserIds = UserRole::withoutGlobalScope(TenantScope::class)
                ->whereHas('role', fn ($roleQuery) => $roleQuery->where('slug', $value))
                ->when($approvalRequest->tenant_id, fn ($roles) => $roles->where('user_roles.tenant_id', $approvalRequest->tenant_id))
                ->pluck('user_id');
            $query->where(fn (Builder $users): Builder => $users->where('role', $value)->orWhereIn('id', $roleUserIds));
        } elseif ($type === 'permission') {
            $query = $query->get()->filter(fn (User $user): bool => $this->permissions->allowsAnyScope($user, $value))->values();
        } elseif ($type === 'manager') {
            $managerId = data_get($approvalRequest->context, 'manager_id')
                ?? data_get($approvalRequest->subject?->toArray() ?? [], 'manager_id')
                ?? data_get($approvalRequest->subject?->toArray() ?? [], 'created_by');
            $query->whereKey((int) $managerId);
        }

        return $query instanceof Builder ? $query->get() : $query;
    }

    /** @return array{0: ?int, 1: ?int} */
    private function scopeFor(Model $subject, User $requester): array
    {
        $schoolId = $subject instanceof School ? (int) $subject->getKey() : ($subject->getAttribute('school_id') ? (int) $subject->getAttribute('school_id') : null);
        $tenantId = $subject->getAttribute('tenant_id') ? (int) $subject->getAttribute('tenant_id') : null;
        if ($tenantId === null && $schoolId !== null) {
            $tenantId = School::withoutGlobalScope(TenantScope::class)->whereKey($schoolId)->value('tenant_id');
        }
        $tenantId ??= $this->tenants->tenantIdForUser($requester);

        return [$tenantId === null ? null : (int) $tenantId, $schoolId];
    }

    private function assertSubject(string $module, Model $subject): void
    {
        $expected = self::SUBJECTS[$module] ?? null;
        if ($expected === null || ! $subject instanceof $expected) {
            throw ValidationException::withMessages(['module' => 'The approval subject does not match the selected workflow module.']);
        }
    }

    private function assertSubjectAccess(User $requester, ?int $tenantId, ?int $schoolId): void
    {
        if ($this->permissions->hasPlatformAccess($requester)) {
            return;
        }

        $requesterTenantId = $this->tenants->tenantIdForUser($requester);
        abort_unless($tenantId !== null && $requesterTenantId === $tenantId, 403, 'This approval subject is outside your workspace.');
        if ($schoolId !== null && $requester->school_id !== null) {
            abort_unless((int) $requester->school_id === $schoolId, 403, 'This approval subject is outside your school scope.');
        }
    }

    private function assertRequestTenantAccess(ApprovalRequest $approvalRequest, User $actor): void
    {
        if ($this->permissions->hasPlatformAccess($actor)) {
            return;
        }

        $tenantId = $this->tenants->tenantIdForUser($actor);
        abort_unless($tenantId !== null && (int) $approvalRequest->tenant_id === $tenantId, 404, 'Approval request not found.');
        if ($approvalRequest->school_id !== null && $actor->school_id !== null) {
            abort_unless((int) $approvalRequest->school_id === (int) $actor->school_id, 404, 'Approval request not found.');
        }
    }

    /** @return Builder<User> */
    private function scopedUsers(ApprovalRequest $approvalRequest): Builder
    {
        $query = User::withoutGlobalScopes()->where('is_active', true);
        if ($approvalRequest->school_id !== null) {
            return $query->where('school_id', $approvalRequest->school_id);
        }
        if ($approvalRequest->tenant_id !== null) {
            return $query->whereIn('school_id', School::withoutGlobalScope(TenantScope::class)->where('tenant_id', $approvalRequest->tenant_id)->select('id'));
        }

        return $query;
    }

    private function matchesConditions(array $conditions, Model $subject, array $context): bool
    {
        foreach ($conditions as $condition) {
            if (! is_array($condition) || ! isset($condition['field'])) {
                continue;
            }
            $actual = data_get($context, $condition['field'], $subject->getAttribute($condition['field']));
            $expected = $condition['value'] ?? null;
            $operator = $condition['operator'] ?? '=';
            $matched = match ($operator) {
                '>' => $actual > $expected,
                '>=' => $actual >= $expected,
                '<' => $actual < $expected,
                '<=' => $actual <= $expected,
                '!=' => (string) $actual !== (string) $expected,
                'in' => in_array($actual, (array) $expected, true),
                default => (string) $actual === (string) $expected,
            };
            if (! $matched) {
                return false;
            }
        }

        return true;
    }

    private function notifyStageApprovers(ApprovalRequest $approvalRequest, string $event): void
    {
        if (! $approvalRequest->currentStage) {
            return;
        }
        $recipients = $this->approversForStage($approvalRequest->currentStage, $approvalRequest)
            ->reject(fn (User $user): bool => (int) $user->getKey() === (int) $approvalRequest->requested_by);
        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new ApprovalRequestNotification($approvalRequest, $event));
        }
    }
}
