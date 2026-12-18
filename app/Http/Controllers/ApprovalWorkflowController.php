<?php

namespace App\Http\Controllers;

use App\Http\Concerns\RespondsWithApi;
use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Services\ApprovalWorkflowService;
use App\Services\AuditActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApprovalWorkflowController extends Controller
{
    use RespondsWithApi;

    public function inbox(Request $request, ApprovalWorkflowService $workflows): View|JsonResponse
    {
        $requests = $workflows->pendingFor($request->user());
        if ($request->expectsJson()) {
            return $this->success($requests->values(), 'Approval requests loaded.');
        }

        return view('approvals.index', compact('requests'));
    }

    public function submit(Request $request, ApprovalWorkflowService $workflows): JsonResponse
    {
        $data = $request->validate([
            'module' => ['required', Rule::in($workflows->modules())],
            'subject_id' => ['required', 'integer', 'min:1'],
            'context' => ['nullable', 'array'],
        ]);
        $subject = $workflows->subjectForModule($data['module'], (int) $data['subject_id']);
        abort_unless($request->user()->can('create', ApprovalRequest::class), 403, 'You do not have permission to submit approval requests.');

        $approvalRequest = $workflows->submit($data['module'], $subject, $request->user(), $data['context'] ?? []);

        return $this->created($approvalRequest->load(['workflow', 'currentStage', 'requester', 'subject']), 'Approval request submitted.');
    }

    public function act(Request $request, int $approvalRequest, ApprovalWorkflowService $workflows): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in($workflows->actions())],
            'comment' => ['nullable', 'string', 'max:4000'],
        ]);
        $approvalRequest = ApprovalRequest::withoutGlobalScopes()->findOrFail($approvalRequest);
        abort_unless($request->user()->can('update', $approvalRequest), 403, 'You are not authorized to act on this approval request.');
        $updated = $workflows->act($approvalRequest, $request->user(), $data['action'], $data['comment'] ?? null);

        if (! $request->expectsJson()) {
            return back()->with('status', 'Approval request updated.');
        }

        return $this->success($updated, 'Approval request updated.');
    }

    public function resubmit(Request $request, int $approvalRequest, ApprovalWorkflowService $workflows): JsonResponse|RedirectResponse
    {
        $approvalRequest = ApprovalRequest::withoutGlobalScopes()->findOrFail($approvalRequest);
        abort_unless($request->user()->can('create', ApprovalRequest::class), 403, 'You do not have permission to resubmit approval requests.');
        $updated = $workflows->resubmit($approvalRequest, $request->user());

        if (! $request->expectsJson()) {
            return back()->with('status', 'Approval request resubmitted.');
        }

        return $this->success($updated, 'Approval request resubmitted.');
    }

    public function storeWorkflow(Request $request, ApprovalWorkflowService $workflows): RedirectResponse
    {
        $data = $this->validatedWorkflow($request, $workflows);
        $workflow = DB::transaction(function () use ($data, $request): ApprovalWorkflow {
            $workflow = ApprovalWorkflow::withoutGlobalScopes()->create([
                'tenant_id' => $data['tenant_id'] ?? null,
                'school_id' => $data['school_id'] ?? null,
                'created_by' => $request->user()->getKey(),
                'module' => $data['module'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'conditions' => $data['conditions'] ?? null,
                'version' => 1,
                'is_active' => $data['is_active'] ?? true,
            ]);
            $this->syncStages($workflow, $data['stages']);

            return $workflow;
        });

        app(AuditActivityService::class)->recordFromRequest($request, 'approval.workflow.created', $workflow, ['module' => $workflow->module]);

        return back()->with('status', 'Approval workflow created.');
    }

    public function updateWorkflow(Request $request, int $id, ApprovalWorkflowService $workflows): RedirectResponse
    {
        $workflow = ApprovalWorkflow::withoutGlobalScopes()->findOrFail($id);
        abort_if(ApprovalRequest::withoutGlobalScopes()->where('approval_workflow_id', $workflow->getKey())->where('status', 'pending')->exists(), 422, 'Pause the workflow before changing stages with active requests.');
        $data = $this->validatedWorkflow($request, $workflows);

        DB::transaction(function () use ($workflow, $data): void {
            $workflow->update([
                'tenant_id' => $data['tenant_id'] ?? null,
                'school_id' => $data['school_id'] ?? null,
                'module' => $data['module'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'conditions' => $data['conditions'] ?? null,
                'version' => $workflow->version + 1,
                'is_active' => $data['is_active'] ?? false,
            ]);
            $workflow->stages()->delete();
            $this->syncStages($workflow, $data['stages']);
        });

        app(AuditActivityService::class)->recordFromRequest($request, 'approval.workflow.updated', $workflow, ['module' => $workflow->module, 'version' => $workflow->version]);

        return back()->with('status', 'Approval workflow updated.');
    }

    public function destroyWorkflow(Request $request, int $id): RedirectResponse
    {
        $workflow = ApprovalWorkflow::withoutGlobalScopes()->findOrFail($id);
        abort_if(ApprovalRequest::withoutGlobalScopes()->where('approval_workflow_id', $workflow->getKey())->where('status', 'pending')->exists(), 422, 'This workflow has active approval requests.');
        $workflow->update(['is_active' => false]);
        app(AuditActivityService::class)->recordFromRequest($request, 'approval.workflow.deactivated', $workflow);

        return back()->with('status', 'Approval workflow deactivated.');
    }

    /** @return array<string, mixed> */
    private function validatedWorkflow(Request $request, ApprovalWorkflowService $workflows): array
    {
        return $request->validate([
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'module' => ['required', Rule::in($workflows->modules())],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'conditions' => ['nullable', 'array'],
            'is_active' => ['nullable', 'boolean'],
            'stages' => ['required', 'array', 'min:1', 'max:20'],
            'stages.*.name' => ['required', 'string', 'max:150'],
            'stages.*.approver_type' => ['required', Rule::in(['role', 'user', 'permission', 'manager'])],
            'stages.*.approver_value' => ['required', 'string', 'max:150'],
            'stages.*.minimum_approvals' => ['nullable', 'integer', 'min:1', 'max:100'],
            'stages.*.sla_hours' => ['nullable', 'integer', 'min:1', 'max:8760'],
            'stages.*.conditions' => ['nullable', 'array'],
        ]);
    }

    /** @param array<int, array<string, mixed>> $stages */
    private function syncStages(ApprovalWorkflow $workflow, array $stages): void
    {
        foreach (array_values($stages) as $position => $stage) {
            $workflow->stages()->create([
                'name' => $stage['name'],
                'position' => $position + 1,
                'approver_type' => $stage['approver_type'],
                'approver_value' => $stage['approver_value'],
                'minimum_approvals' => $stage['minimum_approvals'] ?? 1,
                'sla_hours' => $stage['sla_hours'] ?? null,
                'conditions' => $stage['conditions'] ?? null,
            ]);
        }
    }
}
