<?php

namespace App\Services;

use App\Events\TenantProvisioned;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Branch;
use App\Models\Role;
use App\Models\School;
use App\Models\SchoolSetting;
use App\Models\SchoolSubscription;
use App\Models\Scopes\TenantScope;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\TenantMembership;
use App\Models\TenantSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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
            $documents = $school->documents()->withoutGlobalScope(TenantScope::class);
            if ($documents->doesntExist()) {
                throw ValidationException::withMessages(['documents' => 'At least one school document is required before approval.']);
            }
            if ($documents->where('status', '!=', 'verified')->exists()) {
                throw ValidationException::withMessages(['documents' => 'Verify all required school documents before approval.']);
            }
            $plan = $school->requestedPlan()->where('is_active', true)->first()
                ?? SubscriptionPlan::query()->where('code', 'basic')->where('is_active', true)->first()
                ?? SubscriptionPlan::query()->where('code', 'starter')->where('is_active', true)->firstOrFail();
            $limits = $plan->limits()->pluck('quantity', 'metric')->map(fn ($quantity): int => (int) $quantity)->all();
            $limits = array_merge(['students' => 500, 'users' => 25], $limits);
            $baseSlug = Str::slug($school->slug ?: $school->name);
            $slug = $baseSlug;
            for ($suffix = 2; Tenant::query()->where('slug', $slug)->exists(); $suffix++) {
                $slug = $baseSlug.'-'.$suffix;
            }
            $tenant = Tenant::query()->create(['name' => $school->name, 'slug' => $slug, 'status' => 'pending_activation', 'limits' => $limits]);
            $tenant->domains()->create(['domain' => $slug.'.'.parse_url(config('app.url'), PHP_URL_HOST), 'is_primary' => true, 'verified_at' => now()]);
            $school->update(['tenant_id' => $tenant->id, 'status' => 'approved']);
            $this->provisionSchoolDefaults($tenant, $school);
            SchoolSubscription::query()->create([
                'school_id' => $school->id,
                'tenant_id' => $tenant->id,
                'plan_code' => $plan->code,
                'status' => 'pending_activation',
                'limits' => $limits,
            ]);
            app(SubscriptionService::class)->provisionPending($tenant, $school, $plan);
            $this->ensureDefaultFeatures($tenant);
            $this->ensureDefaultRoles($tenant);
            TenantProvisioned::dispatch($tenant, $school);

            return $tenant;
        });
    }

    public function register(array $attributes, User $owner): Tenant
    {
        return DB::transaction(function () use ($attributes, $owner): Tenant {
            $plan = SubscriptionPlan::query()->where('is_active', true)->where('code', 'basic')->first()
                ?? SubscriptionPlan::query()->where('is_active', true)->where('code', 'starter')->firstOrFail();
            $limits = array_merge(['students' => 500, 'users' => 25], $plan->limits()->pluck('quantity', 'metric')->map(fn ($quantity): int => (int) $quantity)->all(), $attributes['limits'] ?? []);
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
                'verified_at' => now(),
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
            $this->provisionSchoolDefaults($tenant, $school);
            SchoolSubscription::query()->create([
                'school_id' => $school->id,
                'tenant_id' => $tenant->id,
                'plan_code' => $plan->code,
                'status' => 'active',
                'limits' => $limits,
                'starts_at' => now(),
            ]);
            $subscriptions = app(SubscriptionService::class);
            $this->ensureDefaultFeatures($tenant);
            $subscriptions->provisionPending($tenant, $school, $plan);
            $subscriptions->activatePendingForTenant($tenant, false);
            $this->ensureDefaultRoles($tenant);
            TenantProvisioned::dispatch($tenant, $school);

            return $tenant;
        });
    }

    private function ensureDefaultFeatures(Tenant $tenant): void
    {
        foreach (['admissions', 'students', 'attendance', 'finance', 'marketplace'] as $feature) {
            TenantFeature::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['tenant_id' => $tenant->getKey(), 'feature' => $feature],
                ['enabled' => true],
            );
        }
    }

    private function provisionSchoolDefaults(Tenant $tenant, School $school): void
    {
        $school->branding()->withoutGlobalScope(TenantScope::class)->firstOrCreate([], [
            'primary_color' => '#1d4ed8',
            'secondary_color' => '#0f172a',
        ]);

        foreach ([
            'profile.name' => $school->name,
            'general.timezone' => $school->timezone,
            'general.currency' => $school->currency,
        ] as $key => $value) {
            SchoolSetting::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['school_id' => $school->id, 'key' => $key],
                ['value' => $value, 'is_sensitive' => false],
            );
        }
        foreach ([
            'branding.primary_color' => '#1d4ed8',
            'branding.secondary_color' => '#0f172a',
            'general.timezone' => $school->timezone,
            'general.currency' => $school->currency,
        ] as $key => $value) {
            TenantSetting::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['tenant_id' => $tenant->id, 'key' => $key],
                ['value' => $value, 'is_sensitive' => false],
            );
        }

        $startYear = now()->month >= 4 ? now()->year : now()->year - 1;
        $academicYear = AcademicYear::withoutGlobalScope(TenantScope::class)->firstOrCreate(
            ['school_id' => $school->id, 'name' => $startYear.'-'.($startYear + 1)],
            [
                'starts_on' => $startYear.'-04-01',
                'ends_on' => ($startYear + 1).'-03-31',
                'is_current' => true,
                'status' => 'open',
            ],
        );
        Branch::withoutGlobalScope(TenantScope::class)->firstOrCreate(
            ['school_id' => $school->id, 'code' => 'MAIN'],
            ['name' => 'Main Campus', 'is_active' => true],
        );

        foreach ([
            ['name' => 'Term 1', 'starts_on' => $startYear.'-04-01', 'ends_on' => $startYear.'-07-31'],
            ['name' => 'Term 2', 'starts_on' => $startYear.'-08-01', 'ends_on' => $startYear.'-11-30'],
            ['name' => 'Term 3', 'starts_on' => $startYear.'-12-01', 'ends_on' => ($startYear + 1).'-03-31'],
        ] as $term) {
            AcademicTerm::withoutGlobalScope(TenantScope::class)->firstOrCreate(
                ['school_id' => $school->id, 'academic_year_id' => $academicYear->id, 'name' => $term['name']],
                ['starts_on' => $term['starts_on'], 'ends_on' => $term['ends_on'], 'status' => 'active'],
            );
        }
    }

    private function ensureDefaultRoles(Tenant $tenant): void
    {
        $roleSlugs = ['school_admin', 'school_owner', 'principal', 'teacher', 'accountant', 'hr', 'librarian', 'transport_manager', 'student', 'parent'];
        $globalRoles = Role::withoutGlobalScope(TenantScope::class)->whereNull('tenant_id')->whereIn('slug', $roleSlugs)->get();

        foreach ($globalRoles as $globalRole) {
            $tenantRole = Role::withoutGlobalScope(TenantScope::class)->firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $globalRole->slug],
                [
                    'tenant_id' => $tenant->id,
                    'name' => $globalRole->name,
                    'slug' => $globalRole->slug,
                    'is_system' => true,
                    'description' => $globalRole->description,
                ],
            );

            $permissionIds = $globalRole->permissions()->pluck('permissions.id');
            $tenantRole->permissions()->syncWithoutDetaching($permissionIds);
        }
    }
}
