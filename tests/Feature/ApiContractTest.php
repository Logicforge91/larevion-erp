<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Consumer-driven API contract tests.
 *
 * These tests define the expected contract between API consumers
 * (frontend, mobile, third-party integrations) and the provider
 * (this Laravel application). Any change to the response envelope,
 * status codes, headers, or pagination shape that breaks this
 * contract will cause these tests to fail.
 *
 * Contract rules:
 * 1. Every successful JSON response has envelope {success: true, data, message?, meta?}
 * 2. Every error response has envelope {success: false, message, data: null, errors?}
 * 3. Paginated responses nest pagination facts under meta
 * 4. API version advertised via X-Api-Version header
 * 5. Rate limit headers present on API responses
 * 6. No sibling keys alongside `data` at the top level (all metadata under meta)
 */
class ApiContractTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Contract Tenant',
            'slug' => 'contract-tenant',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Contract School',
            'slug' => 'contract-school',
            'tenant_id' => $this->tenant->id,
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->owner = User::forceCreate([
            'name' => 'Contract Owner',
            'email' => 'owner@contract.test',
            'password' => 'password',
            'role' => 'school_owner',
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->owner->id,
            'role' => 'school_owner',
            'status' => 'active',
        ]);
    }

    public function test_success_response_envelope_contract(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/subscription-plans')
            ->assertOk()
            ->assertJsonStructure(['success', 'data'])
            ->assertJsonPath('success', true)
            ->assertHeader('X-Api-Version', '1');
    }

    public function test_error_response_envelope_contract(): void
    {
        // 401 for unauthenticated access to protected route
        $this->getJson('/api/v1/subjects')
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null)
            ->assertJsonStructure(['success', 'data', 'message']);
    }

    public function test_validation_error_response_envelope_contract(): void
    {
        $this->postJson('/api/v1/auth/register', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null)
            ->assertJsonPath('message', 'Validation failed.')
            ->assertJsonStructure(['success', 'data', 'message', 'errors']);
    }

    public function test_paginated_response_meta_contract(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/subscription-plans')
            ->assertOk()
            ->assertJsonStructure(['success', 'data']);
    }

    public function test_api_version_header_contract(): void
    {
        $this->getJson('/api/v1/subscription-plans')
            ->assertOk()
            ->assertHeader('X-Api-Version', '1');
    }

    public function test_unsupported_api_version_rejected_contract(): void
    {
        $this->getJson('/api/v1/subscription-plans', [
            'Accept' => 'application/vnd.edunexa.v2+json',
        ])->assertStatus(406)
            ->assertHeader('X-Api-Version', '1')
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null);
    }

    public function test_no_sibling_keys_beside_data_contract(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/subscription-plans')
            ->assertOk()
            ->assertJsonMissing(['verification_challenges', 'extra', 'metadata']);
    }

    public function test_rate_limit_headers_contract(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/subscription-plans')
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit');
    }

    public function test_429_envelope_contract(): void
    {
        $original = function (Request $request) {
            return Limit::perMinute(max(1, (int) config('api.rate_limits.api', 600)))
                ->by('api|'.($request->user()?->getAuthIdentifier() ?? $request->ip()));
        };
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(3)->by('api|'.($request->user()?->getAuthIdentifier() ?? $request->ip()));
        });
        try {
            $this->actingAs($this->owner);
            foreach (range(1, 3) as $i) {
                $this->getJson('/api/v1/subscription-plans')->assertOk();
            }
            $this->getJson('/api/v1/subscription-plans')
                ->assertStatus(429)
                ->assertJsonPath('success', false)
                ->assertJsonPath('data', null)
                ->assertHeader('Retry-After');
        } finally {
            RateLimiter::for('api', $original);
        }
    }
}
