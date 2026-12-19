<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdvancedTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_directory_uses_server_side_filters_sorting_and_pagination(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'school_id' => null]);
        School::forceCreate(['name' => 'Alpha Academy', 'slug' => 'alpha-academy', 'status' => 'active', 'currency' => 'INR', 'timezone' => 'Asia/Kolkata']);
        School::forceCreate(['name' => 'Beta Academy', 'slug' => 'beta-academy', 'status' => 'suspended', 'currency' => 'INR', 'timezone' => 'Asia/Kolkata']);

        $response = $this->actingAs($admin)->get('/schools?workspace=platform&search=Alpha&sort=name&direction=asc&per_page=10');

        $response->assertOk()
            ->assertSee('Alpha Academy')
            ->assertSee('data-name="Alpha Academy"', false)
            ->assertDontSee('data-name="Beta Academy"', false)
            ->assertSee('1 matching record')
            ->assertSee('Export CSV');
    }

    public function test_school_directory_export_is_filtered_on_the_server(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'school_id' => null]);
        School::forceCreate(['name' => 'Export Alpha', 'slug' => 'export-alpha', 'status' => 'active', 'currency' => 'INR', 'timezone' => 'Asia/Kolkata']);
        School::forceCreate(['name' => 'Export Beta', 'slug' => 'export-beta', 'status' => 'inactive', 'currency' => 'INR', 'timezone' => 'Asia/Kolkata']);

        $response = $this->actingAs($admin)->get(route('super-admin.schools.export', ['search' => 'Export Alpha']));

        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Export Alpha', $csv);
        $this->assertStringNotContainsString('Export Beta', $csv);
    }

    public function test_saved_table_views_are_stored_in_user_preferences(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'school_id' => null]);

        $this->actingAs($admin)
            ->post(route('tables.saved-filters.store', ['table' => 'schools-directory']), [
                'name' => 'Active campuses',
                'state' => [
                    'status' => 'active',
                    'sort' => 'name',
                    'direction' => 'asc',
                    'per_page' => 50,
                    'columns' => ['name', 'status'],
                ],
            ])
            ->assertRedirect();

        $this->assertSame('Active campuses', data_get($admin->fresh()->preferences, 'tables.schools-directory.saved_views.active-campuses.name'));
        $this->assertSame(['name', 'status'], data_get($admin->fresh()->preferences, 'tables.schools-directory.saved_views.active-campuses.state.columns'));
    }
}
