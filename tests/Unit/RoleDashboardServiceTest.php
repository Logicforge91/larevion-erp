<?php

namespace Tests\Unit;

use App\Models\School;
use App\Services\PermissionService;
use App\Services\RoleDashboardService;
use Mockery;
use Tests\TestCase;

class RoleDashboardServiceTest extends TestCase
{
    public function test_portal_dashboard_returns_empty_payload_for_unpersisted_school(): void
    {
        $permissions = Mockery::mock(PermissionService::class);
        $service = new RoleDashboardService($permissions);
        $school = new School;

        foreach (['teacher', 'student', 'parent', 'principal', 'accountant', 'hr'] as $role) {
            $dashboard = $service->portalDashboard($role, $school, null, null, [], []);

            $this->assertSame($role, $dashboard['role']);
            $this->assertSame([], $dashboard['metrics']);
            $this->assertSame([], $dashboard['details']);
            $this->assertFalse($dashboard['canCreateHomework']);
            $this->assertFalse($dashboard['canSubmit']);
            $this->assertFalse($dashboard['canRequestLeave']);
            $this->assertFalse($dashboard['canRecordPayment']);
            $this->assertFalse($dashboard['canReviewLeave']);
            $this->assertArrayHasKey('leaveTypes', $dashboard);
            $this->assertArrayHasKey('paymentMethods', $dashboard);
            $this->assertArrayHasKey('inviteRoles', $dashboard);
        }
    }

    public function test_workspace_dashboard_returns_empty_payload_for_unpersisted_school(): void
    {
        $permissions = Mockery::mock(PermissionService::class);
        $service = new RoleDashboardService($permissions);
        $school = new School;
        $base = ['students' => 0, 'staff' => 0, 'branches' => 0, 'applications' => 0];

        foreach (['school_admin', 'school_owner', 'librarian', 'transport_manager'] as $role) {
            $dashboard = $service->workspaceDashboard($role, $school, $base);

            $this->assertSame($role, $dashboard['role']);
            $this->assertSame([], $dashboard['activity']);
            $this->assertSame([], $dashboard['details']);
            $this->assertFalse($dashboard['canCreate']);
            $this->assertSame(\App\Models\WorkspaceRecord::STATUSES, $dashboard['recordStatuses']);
        }
    }

    public function test_platform_dashboard_has_expected_keys_when_database_is_unavailable(): void
    {
        $permissions = Mockery::mock(PermissionService::class);
        $service = new RoleDashboardService($permissions);

        $dashboard = $service->platformDashboard();

        $this->assertArrayHasKey('openTickets', $dashboard);
        $this->assertArrayHasKey('recentTickets', $dashboard);
        $this->assertArrayHasKey('expiringSoon', $dashboard);
        $this->assertArrayHasKey('suspendedSchools', $dashboard);
        $this->assertArrayHasKey('pendingVendors', $dashboard);
        $this->assertArrayHasKey('schoolsByStatus', $dashboard);
    }
}
