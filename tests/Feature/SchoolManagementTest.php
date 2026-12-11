<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SchoolManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_school_directory_renders_rejected_schools_without_a_missing_status_label_error(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        School::factory()->create(['name' => 'Rejected Academy', 'status' => 'rejected']);

        $this->actingAs($admin)
            ->get(route('super-admin.schools'))
            ->assertOk()
            ->assertSee('Rejected Academy')
            ->assertSee('Rejected');
    }
}
