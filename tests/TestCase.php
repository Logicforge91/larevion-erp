<?php

namespace Tests;

use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function actingAs(Authenticatable $user, $guard = null): static
    {
        parent::actingAs($user, $guard);

        $tenant = null;

        if ($user instanceof User && $user->school_id) {
            $school = School::withoutGlobalScope(TenantScope::class)->find($user->school_id);

            if ($school && ! $school->tenant_id) {
                $tenant = Tenant::query()->create([
                    'name' => $school->name,
                    'slug' => 'test-school-'.$school->getKey(),
                    'status' => 'active',
                ]);
                $school->forceFill(['tenant_id' => $tenant->getKey()])->save();
            } else {
                $tenant = $school?->tenant;
            }

            if ($tenant) {
                TenantMembership::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                    ['tenant_id' => $tenant->getKey(), 'user_id' => $user->getAuthIdentifier()],
                    ['role' => $user->role, 'status' => 'active'],
                );
            }
        }

        if ($tenant instanceof Tenant) {
            app(TenantContext::class)->set($tenant);
        } else {
            app(TenantContext::class)->clear();
        }

        return $this;
    }

    protected function signInAs(string $role): static
    {
        $portalKey = collect(config('portals.modules', []))
            ->search(fn (array $module): bool => ($module['role'] ?? null) === $role);
        $portalKey = $portalKey === false ? $role : $portalKey;
        $email = config('portals.demo_credentials.'.$portalKey.'.email');
        if (! is_string($email) || $email === '') {
            throw new \InvalidArgumentException("No demo account is configured for the [{$role}] role.");
        }

        $user = $email
            ? User::withoutGlobalScope(TenantScope::class)->where('email', $email)->first()
            : null;

        if (! $user) {
            $this->seed();
            $user = User::withoutGlobalScope(TenantScope::class)->where('email', $email)->firstOrFail();
        }

        return $this->actingAs($user);
    }
}
