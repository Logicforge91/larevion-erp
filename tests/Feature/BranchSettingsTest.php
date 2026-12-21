<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BranchSettingsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Branch Test Tenant',
            'slug' => 'branch-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'slug' => 'branch-test-school',
            'tenant_id' => $this->tenant->id,
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);
    }

    public function test_school_admin_can_open_a_branch_record_page(): void
    {
        $admin = $this->userFor('school_admin');
        $branch = $this->school->branches()->create([
            'name' => 'North Campus',
            'code' => 'NORTH',
            'address' => 'North Road',
            'phone' => '+94 11 555 0101',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/settings/branches/records/'.$branch->id)
            ->assertOk()
            ->assertSee('North Campus')
            ->assertSee('NORTH')
            ->assertSee('Edit branch');

        $this->assertTrue(Route::currentRouteNamed('school-admin.branches.show'));
    }

    public function test_branch_record_page_is_scoped_to_the_current_school(): void
    {
        $admin = $this->userFor('school_admin');
        $otherSchool = School::forceCreate([
            'name' => 'Other Academy',
            'slug' => 'other-branch-test-school',
            'tenant_id' => $this->tenant->id,
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $branch = $otherSchool->branches()->create([
            'name' => 'Hidden Campus',
            'code' => 'HIDDEN',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/settings/branches/records/'.$branch->id)
            ->assertNotFound();
    }

    private function userFor(string $role): User
    {
        $user = User::forceCreate([
            'name' => 'Branch Test Admin',
            'email' => $role.'@branch-test.example',
            'password' => 'password',
            'role' => $role,
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => 'active',
        ]);

        return $user;
    }
}
