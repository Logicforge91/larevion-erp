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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('api.rate_limits.api', 5);
        Config::set('api.rate_limits.api_sensitive', 3);
        Config::set('api.rate_limits.webhooks', 3);

        RateLimiter::for('login', function (Request $request): Limit {
            $login = $request->input('login', $request->input('email', ''));
            $login = is_string($login) ? Str::transliterate(Str::lower(trim($login))) : '';
            $key = hash('sha256', implode('|', [$login, $request->ip()]));

            return Limit::perMinute(3)->by($key);
        });

        RateLimiter::for('public-enquiries', function (Request $request): Limit {
            $slug = $request->route('slug', 'default');

            return Limit::perMinute(3)->by(hash('sha256', $request->ip().'|'.$slug));
        });

        RateLimiter::for('api', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(5)->by('api|'.$key);
        });

        RateLimiter::for('api-sensitive', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(3)->by('api-sensitive|'.$key);
        });

        RateLimiter::for('webhooks', function (Request $request): Limit {
            $provider = (string) $request->route('provider', 'default');

            return Limit::perMinute(3)->by(hash('sha256', $request->ip().'|'.$provider));
        });

        $this->tenant = Tenant::create([
            'name' => 'Rate Limit Tenant',
            'slug' => 'rate-limit-tenant',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Rate Limit School',
            'slug' => 'rate-limit-school',
            'tenant_id' => $this->tenant->id,
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->owner = User::forceCreate([
            'name' => 'Rate Limit Owner',
            'email' => 'owner@ratelimit.test',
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

    public function test_api_rate_limit_threshold_is_enforced(): void
    {
        $this->actingAs($this->owner);

        foreach (range(1, 5) as $i) {
            $this->getJson('/api/v1/subscription-plans')
                ->assertOk()
                ->assertHeader('X-RateLimit-Limit');
        }

        $this->getJson('/api/v1/subscription-plans')
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_api_rate_limit_is_per_user_isolated(): void
    {
        $other = User::forceCreate([
            'name' => 'Other User',
            'email' => 'other@ratelimit.test',
            'password' => 'password',
            'role' => 'school_owner',
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $other->id,
            'role' => 'school_owner',
            'status' => 'active',
        ]);

        foreach (range(1, 5) as $i) {
            $this->actingAs($this->owner)
                ->getJson('/api/v1/subscription-plans')
                ->assertOk();
        }

        $this->actingAs($this->owner)
            ->getJson('/api/v1/subscription-plans')
            ->assertStatus(429);

        $this->actingAs($other)
            ->getJson('/api/v1/subscription-plans')
            ->assertOk();
    }

    public function test_api_rate_limit_headers_are_present(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/subscription-plans')
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit')
            ->assertHeader('X-RateLimit-Remaining');
    }

    public function test_api_sensitive_rate_limit_threshold(): void
    {
        $this->actingAs($this->owner);

        // /api/v1/platform/schools uses inline throttle:5,1 (not api-sensitive named limiter)
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/v1/platform/schools', [
                'name' => 'Test School',
                'owner_name' => 'Test Owner',
                'owner_email' => 'test@example.test',
                'documents' => [
                    ['type' => 'registration', 'file' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')],
                ],
            ])->assertCreated();
        }

        $this->postJson('/api/v1/platform/schools', [
            'name' => 'Test School',
            'owner_name' => 'Test Owner',
            'owner_email' => 'test@example.test',
            'documents' => [
                ['type' => 'registration', 'file' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')],
            ],
        ])->assertStatus(429);
    }

    public function test_unauthenticated_api_requests_are_keyed_by_ip(): void
    {
        foreach (range(1, 5) as $i) {
            $this->getJson('/api/v1/subscription-plans')
                ->assertOk();
        }

        $this->getJson('/api/v1/subscription-plans')
            ->assertStatus(429);
    }

    public function test_rate_limit_recovers_after_window(): void
    {
        $this->actingAs($this->owner);

        foreach (range(1, 5) as $i) {
            $this->getJson('/api/v1/subscription-plans')->assertOk();
        }

        $this->getJson('/api/v1/subscription-plans')->assertStatus(429);

        Cache::store('array')->flush();

        $this->actingAs($this->owner)
            ->getJson('/api/v1/subscription-plans')
            ->assertOk();
    }

    public function test_login_rate_limit_threshold(): void
    {
        foreach (range(1, 3) as $i) {
            $this->post('/login', [
                'login' => 'owner@ratelimit.test',
                'password' => 'wrong-password',
                'module' => 'auto',
            ])->assertSessionHasErrors('login');
        }

        $this->post('/login', [
            'login' => 'owner@ratelimit.test',
            'password' => 'wrong-password',
            'module' => 'auto',
        ])->assertStatus(429);
    }

    public function test_login_rate_limit_is_per_credential_isolated(): void
    {
        foreach (range(1, 3) as $i) {
            $this->post('/login', [
                'login' => 'owner@ratelimit.test',
                'password' => 'wrong-password',
                'module' => 'auto',
            ])->assertSessionHasErrors('login');
        }

        $this->post('/login', [
            'login' => 'other@ratelimit.test',
            'password' => 'wrong-password',
            'module' => 'auto',
        ])->assertSessionHasErrors('login');
    }

    public function test_public_enquiries_rate_limit_threshold(): void
    {
        // /contact uses inline throttle:5,1 (5 requests per minute)
        foreach (range(1, 5) as $i) {
            $this->post('/contact', [
                'school_name' => 'Test School',
                'email' => 'test@example.test',
                'campuses' => 1,
                'requirements' => 'test',
            ])->assertStatus(302);
        }

        $this->post('/contact', [
            'school_name' => 'Test School',
            'email' => 'test@example.test',
            'campuses' => 1,
            'requirements' => 'test',
        ])->assertStatus(429);
    }

    public function test_webhook_rate_limit_is_per_provider(): void
    {
        foreach (range(1, 3) as $i) {
            $this->postJson('/api/v1/payments/webhooks/stripe', [
                'id' => 'evt_'.$i,
                'type' => 'payment_intent.succeeded',
                'data' => ['object' => ['id' => 'pi_'.$i]],
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/payments/webhooks/stripe', [
            'id' => 'evt_4',
            'type' => 'payment_intent.succeeded',
            'data' => ['object' => ['id' => 'pi_4']],
        ])->assertStatus(429);

        $this->postJson('/api/v1/payments/webhooks/paypal', [
            'id' => 'evt_paypal',
            'type' => 'payment_captured',
            'data' => ['object' => ['id' => 'pi_paypal']],
        ])->assertStatus(422);
    }

    public function test_rate_limit_429_returns_json_envelope(): void
    {
        $this->actingAs($this->owner);

        foreach (range(1, 5) as $i) {
            $this->getJson('/api/v1/subscription-plans')->assertOk();
        }

        $this->getJson('/api/v1/subscription-plans')
            ->assertStatus(429)
            ->assertJsonPath('success', false);
    }

    public function test_public_api_routes_have_throttle_middleware(): void
    {
        $publicMutationRoutes = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn ($route): bool => str_starts_with($route->uri(), 'api/v1/'))
            ->filter(fn ($route): bool => $this->isPublicApiRoute($route))
            ->filter(fn ($route): bool => collect($route->methods())->contains(fn (string $method): bool => ! in_array($method, ['GET', 'HEAD'], true)));

        $this->assertNotEmpty($publicMutationRoutes);

        $publicMutationRoutes->each(function ($route): void {
            $this->assertTrue(
                collect($route->middleware())->contains(fn (string $middleware): bool => str_starts_with($middleware, 'throttle:')),
                'Route missing throttle middleware: '.$this->routeDescription($route),
            );
        });
    }

    private function isPublicApiRoute($route): bool
    {
        $uri = $route->uri();
        $methods = $route->methods();

        if ($uri === 'api/v1/subscription-plans' && in_array('GET', $methods, true)) {
            return true;
        }

        if ($uri === 'api/v1/platform/schools' && in_array('POST', $methods, true)) {
            return true;
        }

        if ($uri === 'api/v1/certificates/{code}/verify') {
            return true;
        }

        if ($uri === 'api/v1/payments/webhooks/{provider}') {
            return true;
        }

        return in_array($uri, [
            'api/v1/auth/register',
            'api/v1/auth/login',
            'api/v1/auth/forgot-password',
            'api/v1/auth/reset-password',
            'api/v1/auth/verify-otp',
            'api/v1/auth/mfa/verify',
            'api/v1/auth/verify-email/{id}/{hash}',
        ], true);
    }

    private function routeDescription($route): string
    {
        return implode('|', $route->methods()).' '.$route->uri();
    }
}
