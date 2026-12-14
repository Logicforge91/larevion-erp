<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use App\Support\WorkspaceRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * EduNexa single dashboard + single auth module.
 * Covers: one /dashboard entry for all 11 roles, workspace isolation,
 * and the unified login page. Phase 4 removed the deprecated per-role
 * login URLs and the /platform + /workspace aliases (see
 * LegacyRemovalTest).
 */
class UnifiedDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'EduNexa Test Tenant',
            'slug' => 'edunexa-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'greenwood-academy',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);
    }

    private function userFor(string $role, ?int $schoolId = null): User
    {
        return User::forceCreate([
            'name' => ucfirst(str_replace('_', ' ', $role)).' User',
            'email' => $role.'@example.test',
            'password' => 'password',
            'role' => $role,
            'school_id' => $schoolId ?? ($role === 'super_admin' ? null : $this->school->id),
            'is_active' => true,
        ]);
    }

    public function test_dashboard_route_covers_exactly_the_eleven_specification_workspaces(): void
    {
        $this->assertSame(
            ['platform', 'school_owner', 'school_admin', 'principal', 'teacher', 'student', 'parent', 'accountant', 'hr', 'librarian', 'transport_manager'],
            WorkspaceRegistry::edunexaKeys()
        );
    }

    public function test_guest_is_redirected_to_the_single_login_page(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login', [], false));
    }

    public function test_every_role_opens_its_workspace_on_the_single_dashboard(): void
    {
        foreach (WorkspaceRegistry::edunexaKeys() as $key) {
            $workspace = WorkspaceRegistry::edunexaWorkspace($key);
            $user = $this->userFor($workspace['role']);

            $this->actingAs($user)
                ->get('/dashboard')
                ->assertOk()
                ->assertSee('EduNexa', false)
                ->assertSee($workspace['label'], false);
        }
    }

    public function test_users_cannot_open_another_roles_workspace(): void
    {
        $teacher = $this->userFor('teacher');

        $this->actingAs($teacher)
            ->get('/dashboard/platform')
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get('/dashboard/student')
            ->assertForbidden();
    }

    public function test_platform_workspace_is_available_at_the_canonical_dashboard_url(): void
    {
        $admin = $this->userFor('super_admin');

        $this->actingAs($admin)->get('/platform')->assertNotFound();

        $this->actingAs($admin)
            ->get('/dashboard/platform')
            ->assertOk()
            ->assertSee('Platform', false);
    }

    public function test_single_auth_module_renders_and_deprecated_role_logins_are_removed(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('EduNexa', false)
            ->assertSee('Auto-detect', false);

        $this->get('/teacher/login')->assertNotFound();

        $this->get('/login?module=accountant')
            ->assertOk()
            ->assertSee('Accountant', false);
    }
}
