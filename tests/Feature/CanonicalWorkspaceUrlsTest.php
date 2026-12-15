<?php

namespace Tests\Feature;

use App\Http\Controllers\WorkspaceScreenController;
use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Canonical workspace URLs carry the workspace only as ?workspace=…:
 * /schools?workspace=platform (not /platform/schools) and
 * /students?workspace=school_admin (not /workspace/modules/students).
 * The old paths permanently redirect to the canonical form.
 */
class CanonicalWorkspaceUrlsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Canonical URL Tenant',
            'slug' => 'canonical-url-tenant',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'canonical-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);
    }

    private function userFor(string $role): User
    {
        $user = User::forceCreate([
            'name' => ucfirst(str_replace('_', ' ', $role)).' User',
            'email' => $role.'@canonical.test',
            'password' => 'password',
            'role' => $role,
            'school_id' => $role === 'super_admin' ? null : $this->school->id,
            'is_active' => true,
        ]);

        if ($role !== 'super_admin') {
            TenantMembership::forceCreate([
                'tenant_id' => $this->tenant->id,
                'user_id' => $user->id,
                'role' => $role,
                'status' => 'active',
            ]);
        }

        return $user;
    }

    public function test_generated_urls_have_no_workspace_path_prefix(): void
    {
        $this->assertSame('/schools?workspace=platform', route('website.schools', ['workspace' => 'platform'], false));
        $this->assertSame('/schools', route('super-admin.schools.store', [], false));
        $this->assertSame('/schools/1', route('super-admin.schools.update', ['id' => 1], false));
        $this->assertSame('/students', route('school-admin.students.index', [], false));
        $this->assertSame('/admissions', route('school-admin.admissions.index', [], false));
        $this->assertSame('/library', route('super-admin.module', ['module' => 'library'], false));
        $this->assertSame('/settings', route('super-admin.module', ['module' => 'settings'], false));
        $this->assertSame('/settings?workspace=platform', route('super-admin.module', ['module' => 'settings', 'workspace' => 'platform'], false));
        $this->assertFalse(Route::has('super-admin.schools'));
    }

    public function test_no_web_route_keeps_the_old_workspace_path_prefix(): void
    {
        $offenders = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (str_starts_with($uri, 'api/') || str_ends_with((string) $route->getName(), '.legacy')) {
                continue;
            }
            if (str_starts_with($uri, 'platform/') || str_starts_with($uri, 'workspace/')) {
                $offenders[] = $uri.' ['.($route->getName() ?? '').']';
            }
        }

        $this->assertSame([], $offenders, 'Prefixed web routes remain: '.implode(', ', $offenders));
    }

    public function test_platform_schools_directory_uses_the_clean_url(): void
    {
        $this->actingAs($this->userFor('super_admin'))
            ->get('/schools?workspace=platform')
            ->assertOk()
            ->assertSee('schools-directory-page', false);
    }

    public function test_non_platform_user_cannot_open_the_platform_schools_directory(): void
    {
        $this->actingAs($this->userFor('school_admin'))
            ->get('/schools?workspace=platform')
            ->assertForbidden();
    }

    public function test_guest_platform_schools_request_redirects_to_platform_login(): void
    {
        $this->get('/schools?workspace=platform')
            ->assertRedirect('/login?module=platform');
    }

    public function test_guest_still_sees_the_public_schools_page(): void
    {
        $this->get('/schools')
            ->assertOk()
            ->assertSee('Find your school');
    }

    public function test_legacy_platform_schools_url_redirects_to_the_clean_url(): void
    {
        $this->get('/platform/schools?create=1')
            ->assertStatus(301)
            ->assertRedirect('/schools?workspace=platform')
            ->assertSessionHas('open_school_create', true);
    }

    public function test_schools_listing_url_never_carries_the_create_trigger(): void
    {
        $superAdmin = $this->userFor('super_admin');
        $this->actingAs($superAdmin)
            ->get('/schools?workspace=platform&create=1')
            ->assertRedirect('/schools?workspace=platform')
            ->assertSessionHas('open_school_create', true);

        $this->actingAs($superAdmin)
            ->followingRedirects()
            ->get('/schools?workspace=platform&create=1')
            ->assertOk()
            ->assertSee('ui-modal is-open', false);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.module', ['module' => 'create-school']))
            ->assertRedirect('/schools?workspace=platform')
            ->assertSessionHas('open_school_create', true);
    }

    public function test_parent_applications_create_trigger_redirects_to_the_clean_listing_url(): void
    {
        $request = Request::create('/parent/applications?create=1&student_id=5', 'GET');

        $response = app(WorkspaceScreenController::class)
            ->parentScreen($request, 'applications');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('/parent/applications?student_id=5', $response->headers->get('Location') ?? '');
        $this->assertStringNotContainsString('create=', $response->headers->get('Location') ?? '');
        $this->assertTrue((bool) session('open_parent_application_create'));
    }

    public function test_legacy_workspace_modules_url_redirects_to_the_clean_url_for_authenticated_user(): void
    {
        $this->actingAs($this->userFor('school_admin'))
            ->get('/workspace/modules/students')
            ->assertStatus(301)
            ->assertRedirect('/students?workspace=school_admin');
    }

    public function test_legacy_workspace_modules_url_redirects_to_the_clean_url_for_guest(): void
    {
        $this->get('/workspace/modules/admissions?step=2')
            ->assertStatus(301)
            ->assertRedirect('/admissions?step=2');
    }

    public function test_settings_is_dispatched_by_workspace(): void
    {
        $this->actingAs($this->userFor('super_admin'))
            ->get('/settings?workspace=platform')
            ->assertOk()
            ->assertSee('super-admin-module-page', false);

        $this->actingAs($this->userFor('school_admin'))
            ->get('/settings?workspace=school_admin')
            ->assertOk();
    }
}
