<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Branch;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\Vendor;
use App\Services\SubscriptionService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::withoutGlobalScope(TenantScope::class)->firstOrCreate(['email' => 'test@example.com'], [
            'name' => 'Test User',
            'password' => 'password',
        ]);

        $tenant = Tenant::updateOrCreate(['slug' => 'northbridge-academy'], [
            'name' => 'Northbridge Academy',
            'status' => 'active',
        ]);

        $school = School::withoutGlobalScope(TenantScope::class)->updateOrCreate(['slug' => 'northbridge-academy'], [
            'tenant_id' => $tenant->id,
            'name' => 'Northbridge Academy',
            'address' => '18 Lake View Road, Colombo',
            'phone' => '+94 11 245 6800',
            'email' => 'admin@northbridge.edu',
            'timezone' => 'Asia/Colombo',
            'currency' => 'INR',
            'status' => 'active',
        ]);
        $branch = Branch::withoutGlobalScope(TenantScope::class)->updateOrCreate(['school_id' => $school->id, 'code' => 'MAIN'], [
            'name' => 'Main branch',
            'address' => $school->address,
            'phone' => $school->phone,
            'is_active' => true,
        ]);
        $academicYear = AcademicYear::withoutGlobalScope(TenantScope::class)->updateOrCreate(['school_id' => $school->id, 'name' => '2026 / 27'], [
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'is_current' => true,
        ]);

        $starterPlanId = DB::table('subscription_plans')->where('code', 'starter')->value('id');
        $subscription = Subscription::query()->firstOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'school_id' => $school->id,
                'subscription_plan_id' => $starterPlanId,
                'billing_interval' => 'monthly',
                'status' => 'pending_activation',
            ],
        );
        if ($subscription->status === 'pending_activation') {
            app(SubscriptionService::class)->activatePendingForTenant($tenant);
            $subscription = $subscription->refresh();
        }
        DB::table('school_subscriptions')->updateOrInsert(
            ['school_id' => $school->id],
            [
                'tenant_id' => $tenant->id,
                'plan_code' => 'starter',
                'status' => 'active',
                'limits' => json_encode($tenant->limits ?: ['students' => 500, 'users' => 25, 'branches' => 1]),
                'starts_at' => $subscription->starts_at ?? now(),
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );

        $user->update(['school_id' => $school->id, 'role' => 'school_admin']);

        foreach (config('portals.demo_credentials', []) as $moduleKey => $credentials) {
            $module = config('portals.modules.'.$moduleKey, []);
            $role = is_array($module) ? ($module['role'] ?? $moduleKey) : $moduleKey;
            $label = is_array($module) ? ($module['label'] ?? ucfirst($moduleKey)) : ucfirst($moduleKey);
            $demoUser = User::withoutGlobalScope(TenantScope::class)->firstOrNew(['email' => $credentials['email']]);
            $demoUser->forceFill([
                'name' => $label.' Demo',
                'email_verified_at' => now(),
                'password' => $credentials['password'],
                'school_id' => in_array($role, ['super_admin', 'vendor'], true) ? null : $school->id,
                'role' => $role,
                'is_active' => true,
            ])->save();

            if (! in_array($role, ['super_admin', 'vendor'], true)) {
                TenantMembership::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                    ['tenant_id' => $tenant->id, 'user_id' => $demoUser->id],
                    ['role' => $role, 'status' => 'active'],
                );
            }

            if ($role === 'vendor') {
                Vendor::updateOrCreate(['user_id' => $demoUser->id], [
                    'business_name' => 'Larevion Demo Supplies',
                    'slug' => 'larevion-demo-supplies',
                    'email' => $credentials['email'],
                    'status' => 'active',
                ]);
            }
        }

        $this->call(DemoDataSeeder::class);
    }
}
