<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WorkspaceRecord;
use App\Services\PermissionService;
use App\Services\RoleDashboardService;
use App\Services\SubscriptionService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkspaceRecordsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $tenant = Tenant::create(['name' => 'Test Tenant', 'slug' => 'test-tenant', 'status' => 'active']);
        $this->school = $tenant->schools()->create([
            'name' => 'Test School',
            'slug' => 'test-school',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        // super_admin bypasses the RBAC matrix, so the test exercises record
        // persistence/validation rather than permission seeding.
        $this->admin = User::factory()->create([
            'school_id' => $this->school->id,
            'role' => 'super_admin',
        ]);
        $this->actingAs($this->admin);
        session(['tenant_id' => $tenant->id]);
        // Eloquent TenantScope needs a tenant between test requests; the
        // middleware push/restore cycle preserves this tenant per request.
        app(TenantContext::class)->set($tenant);
    }

    public function test_navigation_permission_batch_preserves_scopes_and_overrides_with_four_queries(): void
    {
        $user = User::factory()->create(['role' => 'librarian', 'school_id' => $this->school->id]);
        $roleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'librarian')->value('id');
        DB::table('role_scopes')->insert(['role_id' => $roleId, 'scope_type' => 'class', 'scope_id' => 42]);
        DB::table('user_permissions')->insert([
            'tenant_id' => $this->school->tenant_id,
            'user_id' => $user->id,
            'permission_id' => DB::table('permissions')->where('name', 'library.update')->value('id'),
            'allowed' => false,
        ]);
        DB::table('user_permissions')->insert([
            'tenant_id' => $this->school->tenant_id,
            'user_id' => $user->id,
            'permission_id' => DB::table('permissions')->where('name', 'settings.view')->value('id'),
            'allowed' => true,
        ]);
        $permissions = app(PermissionService::class);
        $requested = ['library.view', 'library.update', 'settings.view', 'transport.view', 'unknown.permission'];
        $expected = array_values(array_filter($requested, fn (string $permission): bool => $permissions->allowsAnyScope($user, $permission)));

        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });
        $actual = $permissions->allowedNavigationPermissions($user, $requested);

        $this->assertSame(['library.view', 'settings.view'], $actual);
        $this->assertSame($expected, $actual);
        $this->assertCount(4, $queries);
    }

    public function test_feature_batch_respects_active_plan_and_tenant_opt_out(): void
    {
        $tenant = app(TenantContext::class)->get();
        $plan = SubscriptionPlan::query()->create(['code' => 'test-features', 'name' => 'Test Features']);
        $plan->features()->createMany([
            ['feature' => 'attendance', 'enabled' => true],
            ['feature' => 'finance', 'enabled' => true],
            ['feature' => 'transport', 'enabled' => false],
        ]);
        Subscription::query()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $this->school->id,
            'subscription_plan_id' => $plan->id,
            'billing_interval' => 'monthly',
            'status' => 'active',
        ]);
        $tenant->features()->createMany([
            ['feature' => 'finance', 'enabled' => false],
            ['feature' => 'transport', 'enabled' => true],
        ]);

        $enabled = app(SubscriptionService::class)->enabledFeatures($tenant, ['attendance', 'finance', 'transport', 'lms']);

        $this->assertSame(['attendance'], $enabled);
    }

    public function test_super_admin_can_import_a_csv_with_a_bom_and_optional_columns(): void
    {
        $file = UploadedFile::fake()->createWithContent('schools.csv', "\xEF\xBB\xBF\"Name\",Phone\nImported School,0\n");

        $this->from(route('super-admin.schools'))
            ->post(route('super-admin.schools.import'), ['file' => $file])
            ->assertRedirect(route('super-admin.schools'))
            ->assertSessionHas('status', '1 school imported.');

        $this->assertDatabaseHas('schools', ['name' => 'Imported School', 'phone' => '0', 'status' => 'active']);
    }

    public function test_school_csv_import_reports_the_invalid_row_and_rolls_back(): void
    {
        $file = UploadedFile::fake()->createWithContent('schools.csv', "Name,Email\nValid School,valid@example.test\nInvalid School,bad-address\n");

        $this->from(route('super-admin.schools'))
            ->post(route('super-admin.schools.import'), ['file' => $file])
            ->assertRedirect(route('super-admin.schools'))
            ->assertSessionHasErrors(['file' => 'CSV row 3: The email field must be a valid email address.']);

        $this->assertDatabaseMissing('schools', ['name' => 'Valid School']);
        $this->assertDatabaseMissing('schools', ['name' => 'Invalid School']);
    }

    public function test_super_admin_web_plan_form_stores_prices_in_minor_units(): void
    {
        $plansUrl = route('super-admin.module', ['module' => 'plans']);

        $this->from($plansUrl)->post(route('super-admin.plans.store'), [
            'code' => 'workspace-monthly',
            'name' => 'Workspace Monthly',
            'monthly_price' => '125.50',
            'annual_price' => '1200.00',
            'currency' => 'usd',
            'trial_days' => 14,
            'is_active' => true,
        ])->assertRedirect($plansUrl)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('subscription_plans', [
            'code' => 'workspace-monthly',
            'monthly_price' => 12550,
            'annual_price' => 120000,
            'currency' => 'USD',
        ]);
    }

    public function test_super_admin_can_schedule_a_school_subscription_plan_change(): void
    {
        $currentPlan = SubscriptionPlan::query()->create(['code' => 'current-test', 'name' => 'Current']);
        $nextPlan = SubscriptionPlan::query()->create(['code' => 'next-test', 'name' => 'Next', 'is_active' => true]);
        $subscription = Subscription::query()->create([
            'tenant_id' => $this->school->tenant_id,
            'school_id' => $this->school->id,
            'subscription_plan_id' => $currentPlan->id,
            'billing_interval' => 'monthly',
            'status' => 'active',
        ]);

        $this->from(route('super-admin.module', ['module' => 'subscriptions']))
            ->patch(route('super-admin.subscriptions.plan.update', ['id' => $subscription->id]), [
                'plan_id' => $nextPlan->id,
                'billing_interval' => 'annual',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'subscription_plan_id' => $currentPlan->id,
            'pending_plan_id' => $nextPlan->id,
            'pending_billing_interval' => 'annual',
        ]);
    }

    public function test_super_admin_can_search_and_paginate_school_subscriptions(): void
    {
        $plan = SubscriptionPlan::query()->create(['code' => 'search-test', 'name' => 'Searchable Plan']);
        $attributes = [
            'tenant_id' => $this->school->tenant_id,
            'school_id' => $this->school->id,
            'subscription_plan_id' => $plan->id,
            'billing_interval' => 'monthly',
        ];
        foreach (range(1, 26) as $number) {
            Subscription::query()->create([...$attributes, 'status' => 'active']);
        }
        Subscription::query()->create([...$attributes, 'status' => 'canceled']);

        $response = $this->get(route('super-admin.module', [
            'module' => 'subscriptions', 'search' => 'Searchable Plan', 'status' => 'active', 'page' => 2,
        ]));

        $response->assertOk()->assertSee('26 matching subscriptions');
        $subscriptions = $response->viewData('moduleRows');
        $this->assertSame(26, $subscriptions->total());
        $this->assertSame(2, $subscriptions->currentPage());
        $this->assertCount(1, $subscriptions);
        $this->assertSame('active', $subscriptions->items()[0]->status);
    }

    public function test_super_admin_dashboard_counts_new_schools_with_cached_billing_stats(): void
    {
        $this->get(route('dashboard'))->assertOk()->assertViewHas('schoolCount', 1);

        School::factory()->create(['tenant_id' => $this->school->tenant_id, 'status' => 'active']);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('schoolCount', 2)
            ->assertViewHas('activeSchools', 2);
    }

    public function test_principal_dashboard_counts_sections_for_its_school(): void
    {
        $class = $this->school->academicClasses()->create(['name' => 'Grade 1', 'code' => 'G1']);
        $class->sections()->create(['school_id' => $this->school->id, 'name' => 'A']);
        $class->sections()->create(['school_id' => $this->school->id, 'name' => 'B']);
        $this->school->academicClasses()->create(['name' => 'Grade 2', 'code' => 'G2']);

        DB::enableQueryLog();
        try {
            $dashboard = app(RoleDashboardService::class)->portalDashboard('principal', $this->school, null, null, [], []);
            $sectionQueries = collect(DB::getQueryLog())
                ->filter(fn (array $entry): bool => str_contains($entry['query'], 'academic_sections'));
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $this->assertSame(['Grade 1' => 2, 'Grade 2' => 0], array_column($dashboard['classes'], 'sections', 'name'));
        $this->assertCount(1, $sectionQueries);
    }

    public function test_workspace_exposes_all_flash_tones_to_the_global_toast_service(): void
    {
        $this->withSession([
            'status' => 'School created.',
            'error' => 'Could not save <record>.',
            'warning' => 'Check the school status.',
            'info' => 'Your report is ready.',
        ])->get(route('super-admin.schools'))
            ->assertOk()
            ->assertSee('data-flash-toast="success">School created.', false)
            ->assertSee('data-flash-toast="error">Could not save &lt;record&gt;.', false)
            ->assertSee('data-flash-toast="warning">Check the school status.', false)
            ->assertSee('data-flash-toast="info">Your report is ready.', false);
    }

    public function test_super_admin_add_school_link_opens_the_directory_form(): void
    {
        $directoryUrl = route('super-admin.schools');

        $this->get($directoryUrl)
            ->assertOk()
            ->assertSee('href="'.$directoryUrl.'?create=1"', false)
            ->assertSee('data-create-modal aria-hidden="true"', false);

        $this->get($directoryUrl.'?create=1')
            ->assertOk()
            ->assertSee('data-create-modal aria-hidden="false"', false)
            ->assertSee('action="'.route('super-admin.schools.directory.store').'"', false);
    }

    public function test_quick_create_reopens_with_validation_errors_without_flashing_passwords(): void
    {
        $directoryUrl = route('super-admin.schools');

        $response = $this->from($directoryUrl)->post(route('super-admin.schools.directory.store'), [
            'name' => 'Hillview School',
            'status' => 'active',
            'admin_name' => 'School Administrator',
            'admin_email' => 'admin@example.test',
            'admin_password' => 'short',
            'admin_password_confirmation' => 'short',
        ]);

        $response->assertRedirect($directoryUrl)
            ->assertSessionHasErrorsIn('createSchool', ['admin_password'])
            ->assertSessionMissingInput('admin_password')
            ->assertSessionMissingInput('admin_password_confirmation');

        $sessionCookie = $response->getCookie(config('session.cookie'));

        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->get($directoryUrl)->assertOk()
            ->assertSee('data-create-modal aria-hidden="false"', false)
            ->assertSee('value="Hillview School"', false);
    }

    public function test_legacy_super_admin_create_school_page_redirects_to_quick_create(): void
    {
        $this->get(route('super-admin.module', ['module' => 'create-school']))
            ->assertRedirect(route('super-admin.schools').'?create=1');
    }

    public function test_admin_can_create_update_and_delete_a_workspace_record(): void
    {
        $this->post(route('school-admin.workspace.records.store', ['module' => 'library', 'screen' => 'catalogue']), [
            'name' => 'Algebra Adventures',
            'detail' => 'ISBN 978-1',
            'owner' => 'Library desk',
            'status' => 'active',
            'notes' => 'Shelf A1',
        ])->assertRedirect();

        $record = WorkspaceRecord::query()->where('name', 'Algebra Adventures')->firstOrFail();
        $this->assertSame('active', $record->status);
        $this->assertSame($this->school->id, $record->school_id);

        $this->patch(route('school-admin.workspace.records.update', [
            'module' => 'library', 'screen' => 'catalogue', 'record' => $record->id,
        ]), [
            'name' => 'Algebra Adventures II',
            'detail' => 'ISBN 978-2',
            'owner' => 'Library desk',
            'status' => 'completed',
            'notes' => 'Moved to Shelf B2',
        ])->assertRedirect();

        $this->assertDatabaseHas('workspace_records', [
            'id' => $record->id,
            'name' => 'Algebra Adventures II',
            'status' => 'completed',
        ]);

        $this->delete(route('school-admin.workspace.records.destroy', [
            'module' => 'library', 'screen' => 'catalogue', 'record' => $record->id,
        ]))->assertRedirect();

        $this->assertDatabaseMissing('workspace_records', ['id' => $record->id]);
    }

    public function test_generic_module_page_renders_dynamic_status_options(): void
    {
        $this->get(route('school-admin.operations.screen', ['module' => 'transport', 'screen' => 'vehicles']))
            ->assertOk()
            ->assertSee('Add vehicle list')
            ->assertSee('Archived');
    }

    public function test_invalid_record_status_is_rejected_by_the_single_status_source(): void
    {
        $this->post(route('school-admin.workspace.records.store', ['module' => 'library', 'screen' => 'catalogue']), [
            'name' => 'Bad Status Book',
            'status' => 'not-a-real-status',
        ])->assertSessionHasErrors('status');
    }
}
