<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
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
        $this->get('/dashboard?workspace=platform')->assertRedirect(route('login', [], false));
    }

    public function test_every_role_opens_its_workspace_on_the_single_dashboard(): void
    {
        foreach (WorkspaceRegistry::edunexaKeys() as $key) {
            $workspace = WorkspaceRegistry::edunexaWorkspace($key);
            $user = $this->userFor($workspace['role']);

            $this->actingAs($user)
                ->get('/dashboard?workspace='.$key)
                ->assertOk()
                ->assertSee('EduNexa', false)
                ->assertSee($workspace['label'], false)
                ->assertSee('/dashboard?workspace='.$key, false);
        }
    }

    public function test_bare_dashboard_redirects_to_the_canonical_workspace_url(): void
    {
        $this->actingAs($this->userFor('teacher'))
            ->get('/dashboard')
            ->assertRedirect('/dashboard?workspace=teacher');

        $this->actingAs($this->userFor('super_admin'))
            ->get('/dashboard?school_id='.$this->school->id)
            ->assertRedirect('/dashboard?workspace=platform&school_id='.$this->school->id);
    }

    public function test_legacy_workspace_path_redirects_to_the_query_parameter_form(): void
    {
        $admin = $this->userFor('super_admin');

        $this->actingAs($admin)
            ->get('/dashboard/platform')
            ->assertStatus(301)
            ->assertRedirect('/dashboard?workspace=platform');

        $this->actingAs($admin)
            ->get('/dashboard/platform?school_id='.$this->school->id)
            ->assertStatus(301)
            ->assertRedirect('/dashboard?workspace=platform&school_id='.$this->school->id);

        $this->actingAs($admin)
            ->get('/dashboard/nope')
            ->assertNotFound();
    }

    public function test_users_cannot_open_another_roles_workspace(): void
    {
        $teacher = $this->userFor('teacher');

        $this->actingAs($teacher)
            ->get('/dashboard?workspace=platform')
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get('/dashboard?workspace=student')
            ->assertForbidden();

        // Permission level is not a bypass: even platform access checks
        // only ever resolve to the caller's own workspace.
        $this->actingAs($this->userFor('super_admin'))
            ->get('/dashboard?workspace=teacher')
            ->assertForbidden();
    }

    public function test_active_tenant_role_assignment_opens_the_assigned_workspace(): void
    {
        $user = $this->userFor('school_admin');

        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $user->id,
            'role' => 'teacher',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get('/dashboard?workspace=teacher')
            ->assertOk()
            ->assertSee('Teacher', false)
            ->assertSee('/dashboard?workspace=teacher', false);
    }

    public function test_unknown_workspace_query_parameter_is_not_found(): void
    {
        $this->actingAs($this->userFor('super_admin'))
            ->get('/dashboard?workspace=nope')
            ->assertNotFound();
    }

    public function test_vendor_is_redirected_from_the_dashboard_to_its_workspace_url(): void
    {
        $vendor = $this->userFor('vendor');

        $this->actingAs($vendor)
            ->get('/dashboard')
            ->assertRedirect('/vendor?workspace=vendor');

        $this->actingAs($vendor)
            ->get('/dashboard?workspace=vendor')
            ->assertRedirect('/vendor?workspace=vendor');

        $this->actingAs($vendor)
            ->get('/dashboard?workspace=platform')
            ->assertForbidden();
    }

    public function test_dashboard_url_generation_uses_the_workspace_query_parameter(): void
    {
        $this->assertSame(
            '/dashboard?workspace=platform',
            route('dashboard', ['workspace' => 'platform'], false)
        );
        $this->assertSame(
            '/dashboard?workspace=platform&school_id=7',
            WorkspaceRegistry::dashboardUrl('platform', ['school_id' => 7])
        );
        $this->assertSame(
            '/vendor?workspace=vendor',
            WorkspaceRegistry::dashboardUrl('vendor')
        );
        $this->assertSame(
            '/dashboard?workspace=teacher',
            WorkspaceRegistry::dashboardUrlForUser($this->userFor('teacher'))
        );

        // The dashboard.workspace name is kept for backwards-compatible
        // generation of the legacy path form, which redirects (301) to
        // the canonical query-parameter URL above.
        $this->assertSame(
            '/dashboard/platform',
            route('dashboard.workspace', ['workspace' => 'platform'], false)
        );
    }

    public function test_platform_workspace_is_available_at_the_canonical_dashboard_url(): void
    {
        $admin = $this->userFor('super_admin');

        $this->actingAs($admin)
            ->get('/platform')
            ->assertStatus(301)
            ->assertRedirect('/login?module=platform');

        $this->actingAs($admin)
            ->get('/dashboard?workspace=platform')
            ->assertOk()
            ->assertSee('Platform', false);
    }

    public function test_admin_can_save_dashboard_layout_widgets_and_filters(): void
    {
        $admin = $this->userFor('super_admin');

        $this->actingAs($admin)
            ->patch(route('dashboard.configuration.update'), [
                'workspace' => 'platform',
                'layout' => 'compact',
                'kpis' => ['metric-schools', 'metric-tickets'],
                'charts' => ['primary-chart'],
                'widgets' => ['activity', 'modules'],
                'filters' => [
                    'date_from' => '2026-01-01',
                    'date_to' => '2026-12-31',
                    'school_id' => $this->school->id,
                    'role' => 'teacher',
                ],
            ])
            ->assertRedirect('/dashboard?workspace=platform&date_from=2026-01-01&date_to=2026-12-31&school_id='.$this->school->id.'&role=teacher');

        $this->assertSame('compact', data_get($admin->refresh()->preferences, 'dashboards.platform.layout'));
        $this->assertSame(['metric-schools', 'metric-tickets'], data_get($admin->preferences, 'dashboards.platform.kpis'));
        $this->assertSame('teacher', data_get($admin->preferences, 'dashboards.platform.filters.role'));
    }

    public function test_non_administrator_cannot_save_another_dashboard_configuration(): void
    {
        $teacher = $this->userFor('teacher');

        $this->actingAs($teacher)
            ->patch(route('dashboard.configuration.update'), [
                'workspace' => 'teacher',
                'layout' => 'compact',
            ])
            ->assertForbidden();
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
