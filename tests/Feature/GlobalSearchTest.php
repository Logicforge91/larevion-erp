<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_workspace_search_returns_the_current_school(): void
    {
        $tenant = Tenant::create([
            'name' => 'Palette Tenant',
            'slug' => 'palette-tenant',
            'status' => 'active',
        ]);
        $school = School::forceCreate([
            'name' => 'Palette School',
            'tenant_id' => $tenant->id,
            'slug' => 'palette-school',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $user = User::forceCreate([
            'name' => 'Palette Principal',
            'email' => 'palette-principal@example.test',
            'password' => 'password',
            'role' => 'principal',
            'school_id' => $school->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => 'principal',
            'status' => 'active',
        ]);
        app(TenantContext::class)->set($tenant);

        $this->actingAs($user)
            ->getJson(route('global.search', ['q' => 'Palette School']))
            ->assertOk()
            ->assertJsonFragment([
                'type' => 'School',
                'title' => 'Palette School',
            ]);
    }

    public function test_workspace_search_does_not_return_another_school(): void
    {
        $tenant = Tenant::create([
            'name' => 'Visible Tenant',
            'slug' => 'visible-tenant',
            'status' => 'active',
        ]);
        $school = School::forceCreate([
            'name' => 'Visible School',
            'tenant_id' => $tenant->id,
            'slug' => 'visible-school',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $hiddenTenant = Tenant::create([
            'name' => 'Hidden Tenant',
            'slug' => 'hidden-tenant',
            'status' => 'active',
        ]);
        School::forceCreate([
            'name' => 'Hidden School',
            'tenant_id' => $hiddenTenant->id,
            'slug' => 'hidden-school',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $user = User::forceCreate([
            'name' => 'Visible Principal',
            'email' => 'visible-principal@example.test',
            'password' => 'password',
            'role' => 'principal',
            'school_id' => $school->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => 'principal',
            'status' => 'active',
        ]);
        app(TenantContext::class)->set($tenant);

        $this->actingAs($user)
            ->getJson(route('global.search', ['q' => 'Hidden School']))
            ->assertOk()
            ->assertJsonPath('data', []);
    }
}
