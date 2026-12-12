<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WorkspaceRecord;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
