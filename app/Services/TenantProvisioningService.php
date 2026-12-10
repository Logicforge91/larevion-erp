<?php

namespace App\Services;

use App\Events\TenantProvisioned;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantProvisioningService
{
    public function provisionApprovedSchool(School $school): Tenant
    {
        return DB::transaction(function () use ($school): Tenant {
            $school = School::withoutGlobalScope(TenantScope::class)->lockForUpdate()->findOrFail($school->id);
            if ($school->tenant_id) {
                return Tenant::query()->findOrFail($school->tenant_id);
            }
            abort_unless($school->status === 'pending', 409, 'Only pending school applications can be provisioned.');
            abort_unless($school->documents()->where('status', '!=', 'verified')->doesntExist() && $school->documents()->exists(), 422, 'Verify all required school documents before approval.');
            $baseSlug = Str::slug($school->slug ?: $school->name);
            $slug = $baseSlug;
            for ($suffix = 2; Tenant::query()->where('slug', $slug)->exists(); $suffix++) {
                $slug = $baseSlug.'-'.$suffix;
            }
            $tenant = Tenant::query()->create(['name' => $school->name, 'slug' => $slug, 'status' => 'pending_activation', 'limits' => ['students' => 500, 'users' => 25, 'branches' => 1]]);
            $tenant->domains()->create(['domain' => $slug.'.'.parse_url(config('app.url'), PHP_URL_HOST), 'is_primary' => true, 'verified_at' => now()]);
            $school->update(['tenant_id' => $tenant->id, 'status' => 'approved']);
            $school->branding()->firstOrCreate([], ['primary_color' => '#1d4ed8', 'secondary_color' => '#0f172a']);
            $school->settings()->upsert([
                ['school_id' => $school->id, 'key' => 'profile.name', 'value' => json_encode($school->name), 'is_sensitive' => false, 'created_at' => now(), 'updated_at' => now()],
                ['school_id' => $school->id, 'key' => 'general.timezone', 'value' => json_encode($school->timezone), 'is_sensitive' => false, 'created_at' => now(), 'updated_at' => now()],
                ['school_id' => $school->id, 'key' => 'general.currency', 'value' => json_encode($school->currency), 'is_sensitive' => false, 'created_at' => now(), 'updated_at' => now()],
            ], ['school_id', 'key'], ['value', 'updated_at']);
            DB::table('school_subscriptions')->insert(['school_id' => $school->id, 'tenant_id' => $tenant->id, 'plan_code' => 'starter', 'status' => 'pending_activation', 'limits' => json_encode(['students' => 500, 'users' => 25, 'branches' => 1]), 'created_at' => now(), 'updated_at' => now()]);
            app(SubscriptionService::class)->provisionPending($tenant, $school);
            $this->ensureDefaultFeatures($tenant);
            TenantProvisioned::dispatch($tenant, $school);

            return $tenant;
        });
    }

    public function register(array $attributes, User $owner): Tenant
    {
        return DB::transaction(function () use ($attributes, $owner): Tenant {
            $limits = array_merge(['students' => 500, 'users' => 25, 'branches' => 1], $attributes['limits'] ?? []);
            $baseSlug = Str::slug($attributes['slug'] ?? $attributes['name']);
            $slug = $baseSlug;
            for ($suffix = 2; Tenant::query()->where('slug', $slug)->exists(); $suffix++) {
                $slug = $baseSlug.'-'.$suffix;
            }

            $tenant = Tenant::query()->create([
                'name' => $attributes['name'],
                'slug' => $slug,
                'status' => 'active',
                'limits' => $limits,
            ]);
            $tenant->domains()->create([
                'domain' => $slug.'.'.parse_url(config('app.url'), PHP_URL_HOST),
                'is_primary' => true,
            ]);
            TenantMembership::query()->create([
                'tenant_id' => $tenant->getKey(),
                'user_id' => $owner->getKey(),
                'role' => 'owner',
                'status' => 'active',
            ]);
            $school = School::query()->create([
                'tenant_id' => $tenant->getKey(),
                'name' => $attributes['name'],
                'slug' => $slug,
                'status' => 'active',
            ]);
            $school->branding()->firstOrCreate([], ['primary_color' => '#1d4ed8', 'secondary_color' => '#0f172a']);
            $school->settings()->upsert([
                ['school_id' => $school->id, 'key' => 'profile.name', 'value' => json_encode($school->name), 'is_sensitive' => false, 'created_at' => now(), 'updated_at' => now()],
                ['school_id' => $school->id, 'key' => 'general.timezone', 'value' => json_encode($school->timezone), 'is_sensitive' => false, 'created_at' => now(), 'updated_at' => now()],
                ['school_id' => $school->id, 'key' => 'general.currency', 'value' => json_encode($school->currency), 'is_sensitive' => false, 'created_at' => now(), 'updated_at' => now()],
            ], ['school_id', 'key'], ['value', 'updated_at']);
            DB::table('school_subscriptions')->insert([
                'school_id' => $school->id,
                'tenant_id' => $tenant->id,
                'plan_code' => 'starter',
                'status' => 'active',
                'limits' => json_encode($limits),
                'starts_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $subscriptions = app(SubscriptionService::class);
            $subscriptions->provisionPending($tenant, $school);
            $subscriptions->activatePendingForTenant($tenant, false);
            $this->ensureDefaultFeatures($tenant);
            TenantProvisioned::dispatch($tenant, $school);

            return $tenant;
        });
    }

    private function ensureDefaultFeatures(Tenant $tenant): void
    {
        $now = now();
        $features = collect(['admissions', 'students', 'attendance', 'finance', 'marketplace'])
            ->map(fn (string $feature): array => [
                'tenant_id' => $tenant->getKey(),
                'feature' => $feature,
                'enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        DB::table('tenant_features')->upsert($features, ['tenant_id', 'feature'], ['updated_at']);
    }
}
