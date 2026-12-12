<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\WorkspaceRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PortalAccessTest extends TestCase
{
    public function test_workspace_registry_distinguishes_roles_from_modules_and_onboarding_modes(): void
    {
        $platform = WorkspaceRegistry::find('platform');

        $this->assertSame('super_admin', $platform['role']);
        $this->assertSame($platform, WorkspaceRegistry::forRole('super_admin'));
        $this->assertContains('super_admin', WorkspaceRegistry::invitableRoles());
        $this->assertNotContains('vendor', WorkspaceRegistry::invitableRoles());
        $this->assertSame(['vendor'], array_keys(WorkspaceRegistry::publicRegistrationWorkspaces()));
    }

    #[DataProvider('workspaceRoutes')]
    public function test_workspace_sign_in_is_available_and_dashboard_requires_authentication(string $homeRoute, string $loginRoute): void
    {
        $this->get(route($loginRoute))->assertOk();

        $this->get(route($homeRoute))->assertRedirect();
    }

    public function test_guest_cannot_open_or_submit_platform_registration(): void
    {
        $this->get(route('super-admin.register'))->assertForbidden();
        $this->post(route('super-admin.register.store'))->assertForbidden();
        $this->post(route('register.store'), ['module' => 'platform'])->assertForbidden();
    }

    public function test_school_account_cannot_submit_staff_registration(): void
    {
        $this->actingAs(User::factory()->make(['role' => 'school_admin', 'is_active' => true]))
            ->post(route('teacher.register.store'))
            ->assertForbidden();
    }

    public function test_super_admin_must_use_the_invitation_flow_for_privileged_registration(): void
    {
        $this->actingAs(User::factory()->make(['role' => 'super_admin', 'is_active' => true]))
            ->post(route('super-admin.register.store'))
            ->assertForbidden();
    }

    public static function workspaceRoutes(): array
    {
        return [
            'Super Admin' => ['platform.home', 'super-admin.login'],
            'School Admin' => ['school-admin.dashboard', 'school-admin.login'],
            'School Owner' => ['school-owner.dashboard', 'school-owner.login'],
            'Principal' => ['principal.portal', 'principal.login'],
            'Teacher' => ['teacher.portal', 'teacher.login'],
            'Student' => ['student.portal', 'student.login'],
            'Parent' => ['parent.portal', 'parent.login'],
            'Accountant' => ['accountant.portal', 'accountant.login'],
            'HR' => ['hr.portal', 'hr.login'],
            'Librarian' => ['librarian.portal', 'librarian.login'],
            'Transport Manager' => ['transport-manager.portal', 'transport-manager.login'],
            'Vendor' => ['vendor.dashboard', 'vendor.login'],
        ];
    }
}
