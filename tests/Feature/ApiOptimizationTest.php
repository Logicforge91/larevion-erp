<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Subject;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API optimization contract: consistent success/error envelopes,
 * clamped pagination with meta, allow-listed filtering/sorting/search,
 * sparse fieldsets, API version negotiation, ETag revalidation and
 * rate-limit headers on the api group (config/api.php).
 */
class ApiOptimizationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'API Optimization Tenant',
            'slug' => 'api-optimization-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Api Test School',
            'tenant_id' => $this->tenant->id,
            'slug' => 'api-test-school',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->admin = User::forceCreate([
            'name' => 'Super Admin',
            'email' => 'api-admin@example.test',
            'password' => 'password',
            'role' => 'super_admin',
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->admin->id,
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        foreach ([['MAT', 'Mathematics'], ['ENG', 'English'], ['SCI', 'Science']] as [$code, $name]) {
            Subject::forceCreate([
                'school_id' => $this->school->id,
                'code' => $code,
                'name' => $name,
                'type' => 'core',
                'maximum_marks' => 100,
                'is_active' => true,
            ]);
        }
    }

    public function test_public_plans_use_envelope_version_and_rate_limit_headers(): void
    {
        $this->getJson('/api/v1/subscription-plans')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['success', 'data'])
            ->assertHeader('X-Api-Version', '1')
            ->assertHeader('X-RateLimit-Limit');
    }

    public function test_unsupported_api_version_is_rejected_with_envelope(): void
    {
        $this->getJson('/api/v1/subscription-plans', ['Accept' => 'application/vnd.edunexa.v2+json'])
            ->assertStatus(406)
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null)
            ->assertHeader('X-Api-Version', '1');
    }

    public function test_conditional_get_returns_304_with_etag(): void
    {
        $etag = $this->getJson('/api/v1/subscription-plans')->assertOk()->headers->get('ETag');

        $this->assertNotNull($etag);
        $this->actingAs($this->admin)
            ->get('/api/v1/subscription-plans', ['If-None-Match' => $etag])
            ->assertStatus(304);
    }

    public function test_error_responses_share_the_envelope(): void
    {
        $this->getJson('/api/v1/subjects')
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null);
    }

    public function test_subjects_paginate_with_meta_and_clamped_per_page(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/v1/subjects?per_page=2&page=2')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonCount(1, 'data');

        $this->actingAs($this->admin)
            ->getJson('/api/v1/subjects?per_page=0')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data');

        $this->actingAs($this->admin)
            ->getJson('/api/v1/subjects?per_page=99999')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 500);
    }

    public function test_subjects_support_search_and_sorting(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/v1/subjects?search=math')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Mathematics');

        $this->actingAs($this->admin)
            ->getJson('/api/v1/subjects?sort=-name')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Science');
    }

    public function test_sparse_fieldsets_strip_unrequested_fields(): void
    {
        $items = $this->actingAs($this->admin)
            ->getJson('/api/v1/subjects?fields=name')
            ->assertOk()
            ->json('data');

        $this->assertNotEmpty($items);
        foreach ($items as $item) {
            $this->assertEqualsCanonicalizing(['id', 'name'], array_keys($item));
        }
    }
}
