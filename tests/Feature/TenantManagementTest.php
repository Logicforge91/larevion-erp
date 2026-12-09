<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_register_unique_tenants(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin)->postJson('/api/v1/platform/tenants', ['name' => 'Westfield School'])->assertCreated();
        $this->actingAs($admin)->postJson('/api/v1/platform/tenants', ['name' => 'Westfield School'])->assertCreated()->assertJsonPath('data.slug', 'westfield-school-2');
        $this->assertDatabaseCount('tenants', 2);
        $this->assertDatabaseCount('schools', 2);
    }

    public function test_platform_tenant_management_requires_platform_role(): void
    {
        $school = School::query()->create(['name' => 'Lake School', 'slug' => 'lake-school']);
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        $this->actingAs($user)->getJson('/api/v1/platform/tenants')->assertForbidden();
    }

    public function test_tenant_settings_use_resolved_membership_and_ignore_query_tenant_id(): void
    {
        $school = School::query()->create(['name' => 'Cedar School', 'slug' => 'cedar-school']);
        $tenant = Tenant::query()->create(['name' => 'Cedar School', 'slug' => 'cedar-school', 'status' => 'active']);
        $school->update(['tenant_id' => $tenant->id]);
        $member = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $member->id, 'role' => 'school_admin', 'status' => 'active']);
        $this->actingAs($member)->withServerVariables(['HTTP_HOST' => 'cedar-school.'.parse_url(config('app.url'), PHP_URL_HOST)])
            ->patchJson('/api/v1/tenant/settings?tenant_id=999', ['settings' => [['key' => 'general.timezone', 'value' => 'Asia/Kolkata']]])
            ->assertOk()->assertJsonFragment(['general.timezone' => 'Asia/Kolkata']);
        $this->assertDatabaseHas('tenant_settings', ['tenant_id' => $tenant->id, 'key' => 'general.timezone']);
    }

    public function test_suspended_tenant_is_unavailable_to_members(): void
    {
        $school = School::query()->create(['name' => 'Oak School', 'slug' => 'oak-school']);
        $tenant = Tenant::query()->create(['name' => 'Oak School', 'slug' => 'oak-school', 'status' => 'suspended']);
        $school->update(['tenant_id' => $tenant->id]);
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'school_admin', 'status' => 'active']);
        $this->actingAs($user)->withServerVariables(['HTTP_HOST' => 'oak-school.'.parse_url(config('app.url'), PHP_URL_HOST)])
            ->getJson('/api/v1/tenant/settings')->assertStatus(423);
    }

    public function test_school_owned_models_are_scoped_to_the_tenant_context(): void
    {
        $one = Tenant::query()->create(['name' => 'One', 'slug' => 'one']);
        $two = Tenant::query()->create(['name' => 'Two', 'slug' => 'two']);
        $schoolOne = School::query()->create(['tenant_id' => $one->id, 'name' => 'One', 'slug' => 'school-one']);
        $schoolTwo = School::query()->create(['tenant_id' => $two->id, 'name' => 'Two', 'slug' => 'school-two']);
        User::factory()->create(['school_id' => $schoolOne->id, 'role' => 'school_admin']);
        User::factory()->create(['school_id' => $schoolTwo->id, 'role' => 'school_admin']);
        app(TenantContext::class)->set($one);
        $this->assertSame(1, User::query()->count());
        $this->assertSame(1, School::query()->count());
        $this->assertNull(School::query()->find($schoolTwo->id));
        app(TenantContext::class)->clear();
    }
}
