<?php

namespace Tests\Feature;

use App\Models\ApprovalWorkflow;
use App\Models\LeaveApplication;
use App\Models\School;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\ApprovalRequestNotification;
use App\Services\ApprovalWorkflowService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();
        $this->school = School::factory()->create(['tenant_id' => $this->tenant->id]);
        app(TenantContext::class)->set($this->tenant);
    }

    public function test_request_moves_through_configured_stages_and_notifies_approvers(): void
    {
        Notification::fake();
        $requester = User::factory()->create(['role' => 'teacher', 'school_id' => $this->school->id]);
        $principal = User::factory()->create(['role' => 'principal', 'school_id' => $this->school->id]);
        $workflow = ApprovalWorkflow::withoutGlobalScopes()->create([
            'module' => 'leave',
            'name' => 'Leave approvals',
            'tenant_id' => $this->tenant->id,
            'school_id' => $this->school->id,
            'created_by' => $principal->id,
            'is_active' => true,
        ]);
        $workflow->stages()->create(['name' => 'Principal review', 'position' => 1, 'approver_type' => 'role', 'approver_value' => 'principal']);
        $leave = LeaveApplication::create([
            'tenant_id' => $this->tenant->id,
            'school_id' => $this->school->id,
            'employee_id' => $requester->id,
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addDay()->toDateString(),
            'leave_type' => 'casual',
            'reason' => 'Family appointment',
            'status' => 'pending',
        ]);

        $service = app(ApprovalWorkflowService::class);
        $approval = $service->submit('leave', $leave, $requester);

        $this->assertSame('pending', $approval->status);
        $this->assertTrue($service->canAct($principal, $approval));
        $this->assertFalse($service->canAct($requester, $approval));
        Notification::assertSentTo($principal, ApprovalRequestNotification::class);

        $updated = $service->act($approval, $principal, 'approve', 'Approved by principal.');

        $this->assertSame('approved', $updated->status);
        $this->assertNull($updated->current_stage_id);
        $this->assertDatabaseHas('approval_actions', ['approval_request_id' => $approval->id, 'action' => 'approve', 'actor_id' => $principal->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'approval.approve', 'entity_id' => $approval->id]);
    }

    public function test_global_workflow_is_used_when_no_school_specific_workflow_exists(): void
    {
        $requester = User::factory()->create(['role' => 'teacher', 'school_id' => $this->school->id]);
        $workflow = ApprovalWorkflow::withoutGlobalScopes()->create(['module' => 'leave', 'name' => 'Global leave workflow', 'is_active' => true]);
        $workflow->stages()->create(['name' => 'HR review', 'position' => 1, 'approver_type' => 'role', 'approver_value' => 'hr']);
        $leave = LeaveApplication::create([
            'tenant_id' => $this->tenant->id,
            'school_id' => $this->school->id,
            'employee_id' => $requester->id,
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->toDateString(),
            'leave_type' => 'casual',
            'reason' => 'Personal work',
            'status' => 'pending',
        ]);

        $approval = app(ApprovalWorkflowService::class)->submit('leave', $leave, $requester);

        $this->assertSame($workflow->id, $approval->approval_workflow_id);
    }
}
