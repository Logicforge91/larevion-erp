<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Branch;
use App\Models\Guardian;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Student;
use App\Models\StudentGuardian;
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
                TenantMembership::updateOrCreate(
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

        foreach ([
            ['admission_number' => 'ADM-001', 'first_name' => 'Student', 'last_name' => 'A', 'class_name' => '10', 'section' => 'A', 'roll_number' => 1],
            ['admission_number' => 'ADM-002', 'first_name' => 'Student', 'last_name' => 'B', 'class_name' => '10', 'section' => 'B', 'roll_number' => 2],
            ['admission_number' => 'ADM-003', 'first_name' => 'Student', 'last_name' => 'C', 'class_name' => '9', 'section' => 'A', 'roll_number' => 3],
            ['admission_number' => 'ADM-004', 'first_name' => 'Student', 'last_name' => 'D', 'class_name' => '8', 'section' => 'A', 'roll_number' => 4],
            ['admission_number' => 'ADM-005', 'first_name' => 'Student', 'last_name' => 'E', 'class_name' => '9', 'section' => 'B', 'roll_number' => 5],
            ['admission_number' => 'ADM-006', 'first_name' => 'Student', 'last_name' => 'F', 'class_name' => '10', 'section' => 'A', 'roll_number' => 6],
        ] as $student) {
            Student::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['school_id' => $school->id, 'admission_number' => $student['admission_number']],
                $student + ['branch_id' => $branch->id, 'academic_year_id' => $academicYear->id, 'status' => 'active'],
            );
        }

        $demoStudentUser = User::withoutGlobalScope(TenantScope::class)->where('email', config('portals.demo_credentials.student.email'))->first();
        $demoParentUser = User::withoutGlobalScope(TenantScope::class)->where('email', config('portals.demo_credentials.parent.email'))->first();
        $demoStudent = Student::withoutGlobalScope(TenantScope::class)->where('school_id', $school->id)->where('admission_number', 'ADM-001')->first();

        if ($demoStudent && $demoStudentUser) {
            $demoStudent->update(['user_id' => $demoStudentUser->id]);
        }

        if ($demoStudent && $demoParentUser) {
            $guardian = Guardian::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['school_id' => $school->id, 'user_id' => $demoParentUser->id],
                ['name' => $demoParentUser->name, 'email' => $demoParentUser->email, 'phone' => '+94 77 000 0000'],
            );

            StudentGuardian::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['school_id' => $school->id, 'student_id' => $demoStudent->id, 'guardian_id' => $guardian->id],
                ['relationship' => 'Parent', 'is_primary' => true, 'authorized_for_portal' => true, 'receives_academic_notices' => true, 'receives_financial_notices' => true],
            );
        }
    }
}
