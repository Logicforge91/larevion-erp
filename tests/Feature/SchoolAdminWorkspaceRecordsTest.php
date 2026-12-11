<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\WorkspaceRecord;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class SchoolAdminWorkspaceRecordsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_school_admin_can_create_update_and_delete_a_workspace_record(): void
    {
        ['school' => $school, 'user' => $admin] = $this->createSchoolAdmin();

        $createResponse = $this->actingAs($admin)->post(route('school-admin.workspace.records.store', ['module' => 'library', 'screen' => 'catalogue']), [
            'name' => 'Science reference catalogue',
            'detail' => 'LIB-001',
            'owner' => 'Library team',
            'effective_date' => '2027-01-15',
            'status' => 'active',
            'notes' => 'Reference materials for the new academic year.',
        ]);

        $createResponse->assertRedirect()->assertSessionHas('status', 'Record created successfully.');
        $record = WorkspaceRecord::withoutGlobalScopes()->where('school_id', $school->id)->firstOrFail();
        $this->assertModelExists($record);

        $this->actingAs($admin)->patch(route('school-admin.workspace.records.update', [
            'module' => 'library',
            'screen' => 'catalogue',
            'record' => $record->id,
        ]), [
            'name' => 'Updated catalogue',
            'detail' => 'LIB-002',
            'owner' => 'Academic library',
            'effective_date' => '2027-02-15',
            'status' => 'completed',
            'notes' => 'Updated notes.',
        ])->assertRedirect()->assertSessionHas('status', 'Record updated successfully.');

        $this->assertDatabaseHas('workspace_records', [
            'id' => $record->id,
            'school_id' => $school->id,
            'name' => 'Updated catalogue',
            'status' => 'completed',
        ]);

        $this->actingAs($admin)->delete(route('school-admin.workspace.records.destroy', [
            'module' => 'library',
            'screen' => 'catalogue',
            'record' => $record->id,
        ]))->assertRedirect()->assertSessionHas('status', 'Record deleted successfully.');

        $this->assertModelMissing($record);
    }

    public function test_school_admin_can_import_and_bulk_update_workspace_records(): void
    {
        ['school' => $school, 'user' => $admin] = $this->createSchoolAdmin();
        $csv = "name,detail,owner,status\n".
            "Book catalogue,LIB-001,Library team,active\n".
            "Reading campaign,LIB-002,Student council,pending\n";

        $this->actingAs($admin)->post(route('school-admin.workspace.records.import', ['module' => 'library', 'screen' => 'catalogue']), [
            'file' => UploadedFile::fake()->createWithContent('catalogue.csv', $csv),
        ])->assertRedirect()->assertSessionHas('status', '2 record(s) imported successfully.');

        $records = WorkspaceRecord::withoutGlobalScopes()->where('school_id', $school->id)->get();
        $this->assertCount(2, $records);

        $this->actingAs($admin)->post(route('school-admin.workspace.records.bulk', ['module' => 'library', 'screen' => 'catalogue']), [
            'action' => 'status',
            'status' => 'completed',
            'ids' => $records->pluck('id')->all(),
        ])->assertRedirect()->assertSessionHas('status', '2 record(s) updated successfully.');

        $this->assertSame(2, WorkspaceRecord::withoutGlobalScopes()->where('school_id', $school->id)->where('status', 'completed')->count());
    }

    public function test_workspace_records_are_isolated_between_school_workspaces(): void
    {
        ['user' => $admin] = $this->createSchoolAdmin('one');
        ['school' => $otherSchool] = $this->createSchoolAdmin('two');
        $record = WorkspaceRecord::withoutGlobalScopes()->create([
            'school_id' => $otherSchool->id,
            'module' => 'library',
            'screen' => 'catalogue',
            'name' => 'Other school record',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->delete(route('school-admin.workspace.records.destroy', [
            'module' => 'library',
            'screen' => 'catalogue',
            'record' => $record->id,
        ]))->assertNotFound();

        $this->assertModelExists($record);
    }

    /**
     * @return array{tenant: Tenant, school: School, user: User}
     */
    private function createSchoolAdmin(string $suffix = ''): array
    {
        $slug = 'workspace-records-'.($suffix !== '' ? $suffix.'-' : '').Str::lower(Str::random(8));
        $tenant = Tenant::query()->create([
            'name' => 'Workspace Records '.Str::upper(Str::random(5)),
            'slug' => $slug,
            'status' => 'active',
        ]);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => 'school_admin',
            'status' => 'active',
        ]);

        return compact('tenant', 'school', 'user');
    }
}
