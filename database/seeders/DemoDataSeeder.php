<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed a complete, repeatable demo workspace for local development.
     */
    public function run(): void
    {
        $context = $this->foundation();
        $this->security($context);
        $this->academic($context);
        $this->staff($context);
        $this->students($context);
        $this->admissions($context);
        $this->attendance($context);
        $this->timetable($context);
        $this->learning($context);
        $this->examinations($context);
        $this->finance($context);
        $this->marketplace($context);
        $this->operations($context);
    }

    /** @return array<string, mixed> */
    private function foundation(): array
    {
        $tenant = Tenant::withoutGlobalScope(TenantScope::class)->updateOrCreate(
            ['slug' => 'northbridge-academy'],
            ['name' => 'Northbridge Academy', 'status' => 'active', 'limits' => $this->json(['students' => 500, 'users' => 50, 'branches' => 5])],
        );
        $school = School::withoutGlobalScope(TenantScope::class)->updateOrCreate(
            ['slug' => 'northbridge-academy'],
            [
                'tenant_id' => $tenant->getKey(), 'name' => 'Northbridge Academy',
                'address' => '18 Lake View Road, Colombo', 'phone' => '+94 11 245 6800',
                'email' => 'admin@northbridge.edu', 'timezone' => 'Asia/Colombo',
                'currency' => 'LKR', 'status' => 'active',
            ],
        );
        $branch = $this->upsert('branches', ['school_id' => $school->id, 'code' => 'MAIN'], [
            'name' => 'Main branch', 'address' => $school->address, 'phone' => $school->phone, 'is_active' => true,
        ]);
        $year = $this->upsert('academic_years', ['school_id' => $school->id, 'name' => '2026 / 27'], [
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'is_current' => true, 'status' => 'open',
        ]);

        $users = [];
        foreach (config('portals.demo_credentials', []) as $key => $credentials) {
            $role = config('portals.modules.'.$key.'.role', $key);
            $user = User::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['email' => $credentials['email']],
                [
                    'name' => config('portals.modules.'.$key.'.label', Str::headline($key)).' Demo',
                    'password' => $credentials['password'], 'school_id' => in_array($role, ['super_admin', 'vendor'], true) ? null : $school->id,
                    'role' => $role, 'is_active' => true, 'email_verified_at' => now(),
                ],
            );
            $users[$role] = $user;
            $this->upsert('tenant_memberships', ['tenant_id' => $tenant->id, 'user_id' => $user->id], ['role' => $role, 'status' => 'active']);
        }

        $department = $this->upsert('departments', ['school_id' => $school->id, 'code' => 'ACADEMIC'], [
            'name' => 'Academic department', 'description' => 'Teaching and learning staff', 'is_active' => true,
        ]);
        foreach (['teacher', 'principal', 'accountant', 'hr'] as $role) {
            $users[$role]?->update(['department_id' => $department, 'school_id' => $school->id]);
        }
        $this->rbac($tenant->id, $school->id, $users);
        $this->subscription($tenant->id, $school->id);
        foreach ([
            'general.timezone' => 'Asia/Colombo', 'general.language' => 'en', 'general.currency' => 'LKR',
            'academic.grading' => 'percentage', 'academic.promotion' => 'manual',
            'admissions.applications_open' => true, 'admissions.fee_amount' => 2500,
        ] as $key => $value) {
            $this->upsert('school_settings', ['school_id' => $school->id, 'key' => $key], ['value' => $this->json($value), 'is_sensitive' => false]);
        }
        $this->upsert('school_branding', ['school_id' => $school->id], ['primary_color' => '#4f46e5', 'secondary_color' => '#0f172a', 'settings' => $this->json(['brand_name' => 'Larevion ERP'])]);
        $this->upsert('school_contacts', ['school_id' => $school->id, 'email' => 'principal@northbridge.edu'], ['name' => 'Dr. Maya Perera', 'phone' => '+94 77 123 4567', 'title' => 'Principal', 'contact_type' => 'principal', 'is_primary' => true]);
        $this->upsert('school_approvals', ['school_id' => $school->id], ['reviewed_by' => $users['super_admin']->id, 'status' => 'approved', 'notes' => 'Demo school approved.', 'reviewed_at' => now()]);
        $this->upsert('tenant_domains', ['tenant_id' => $tenant->id, 'domain' => 'northbridge.local'], ['is_primary' => true, 'verified_at' => now()]);
        $this->upsert('tenant_settings', ['tenant_id' => $tenant->id, 'key' => 'workspace.default_branch'], ['value' => $this->json(['branch_id' => $branch]), 'is_sensitive' => false]);

        return ['tenant' => $tenant->id, 'school' => $school->id, 'branch' => $branch, 'year' => $year, 'users' => $users, 'department' => $department];
    }

    /** @param array<string, mixed> $context */
    private function security(array $context): void
    {
        $parent = $context['users']['parent'];
        $this->upsertCreatedOnly('login_attempts', ['login' => $parent->email, 'ip_address' => '127.0.0.1', 'successful' => true], []);
        $this->upsert('user_devices', ['user_id' => $parent->id, 'device_key' => hash('sha256', 'demo-parent-browser')], ['name' => 'Demo parent browser', 'ip_address' => '127.0.0.1', 'user_agent' => 'Demo browser', 'last_seen_at' => now()]);
        $this->upsert('user_invitations', ['tenant_id' => $context['tenant'], 'email' => 'counsellor.demo@northbridge.edu'], ['invited_by' => $context['users']['school_admin']->id, 'role' => 'teacher', 'token_hash' => hash('sha256', 'demo-teacher-invitation'), 'expires_at' => now()->addDays(7)]);
        $this->upsert('mfa_recovery_codes', ['user_id' => $context['users']['super_admin']->id, 'code_hash' => hash('sha256', 'DEMO-MFA-RECOVERY-001')], ['used_at' => null]);
    }

    private function rbac(int $tenantId, int $schoolId, array $users): void
    {
        foreach ([
            ['admissions.apply', 'admissions', 'apply'], ['dashboard.view', 'dashboard', 'view'],
            ['communication.view', 'communication', 'view'], ['documents.view', 'documents', 'view'],
        ] as [$name, $module, $action]) {
            $permissionId = $this->upsert('permissions', ['name' => $name], ['module' => $module, 'action' => $action, 'description' => Str::headline($name)]);
            $roles = $name === 'admissions.apply' ? ['super_admin', 'parent'] : ['super_admin', 'school_admin'];
            foreach ($roles as $slug) {
                $roleId = DB::table('roles')->where('slug', $slug)->whereNull('tenant_id')->value('id');
                if ($roleId) {
                    $this->upsert('role_permissions', ['role_id' => $roleId, 'permission_id' => $permissionId], []);
                }
            }
        }
        foreach ($users as $user) {
            $roleId = DB::table('roles')->where('slug', $user->role)->whereNull('tenant_id')->value('id');
            if ($roleId) {
                $this->upsert('user_roles', ['tenant_id' => $tenantId, 'user_id' => $user->id, 'role_id' => $roleId], ['assigned_by' => $users['super_admin']->id]);
            }
        }

        $schoolAdminRoleId = DB::table('roles')->where('slug', 'school_admin')->whereNull('tenant_id')->value('id');
        $settingsPermissionId = DB::table('permissions')->where('name', 'settings.update')->value('id');
        if ($schoolAdminRoleId) {
            $this->upsert('role_scopes', ['role_id' => $schoolAdminRoleId, 'scope_type' => 'school', 'scope_id' => $schoolId], []);
        }
        if ($settingsPermissionId) {
            $this->upsert('user_permissions', ['tenant_id' => $tenantId, 'user_id' => $users['school_admin']->id, 'permission_id' => $settingsPermissionId], ['allowed' => true, 'assigned_by' => $users['super_admin']->id]);
        }
        $this->upsert('role_permission_audits', ['tenant_id' => $tenantId, 'actor_id' => $users['super_admin']->id, 'action' => 'demo.seeded'], ['changes' => $this->json(['message' => 'Demo role permissions provisioned'])]);
    }

    private function subscription(int $tenantId, int $schoolId): void
    {
        $plan = $this->upsert('subscription_plans', ['code' => 'starter'], ['name' => 'Starter', 'description' => 'Starter school workspace', 'monthly_price' => 0, 'annual_price' => 0, 'currency' => 'LKR', 'trial_days' => 14, 'is_active' => true]);
        $coupon = $this->upsert('subscription_coupons', ['code' => 'DEMO-STARTER'], ['discount_type' => 'fixed', 'discount_amount' => 0, 'max_redemptions' => 100, 'redemptions' => 1, 'starts_at' => now()->subMonth(), 'expires_at' => now()->addMonths(3), 'is_active' => true]);
        foreach (['admissions', 'students', 'attendance', 'finance', 'marketplace', 'examinations', 'assignments', 'lms'] as $feature) {
            $this->upsert('plan_features', ['subscription_plan_id' => $plan, 'feature' => $feature], ['enabled' => true]);
            $this->upsert('tenant_features', ['tenant_id' => $tenantId, 'feature' => $feature], ['enabled' => true]);
        }
        foreach (['students' => 500, 'users' => 50, 'branches' => 5] as $metric => $quantity) {
            $this->upsert('plan_limits', ['subscription_plan_id' => $plan, 'metric' => $metric], ['quantity' => $quantity, 'overage_unit_amount' => 0]);
            $this->upsert('tenant_usage', ['tenant_id' => $tenantId, 'metric' => $metric, 'period_start' => '2026-01-01'], ['quantity' => 6]);
        }
        $subscription = $this->upsert('subscriptions', ['tenant_id' => $tenantId, 'school_id' => $schoolId], ['subscription_plan_id' => $plan, 'coupon_id' => $coupon, 'billing_interval' => 'monthly', 'status' => 'active', 'starts_at' => now()->subDays(20), 'trial_ends_at' => now()->addDays(10), 'current_period_start' => now()->startOfMonth(), 'current_period_end' => now()->endOfMonth(), 'cancel_at_period_end' => false, 'suspended_by_billing' => false]);
        $invoice = $this->upsert('subscription_invoices', ['number' => 'SUB-INV-2026-001'], ['subscription_id' => $subscription, 'status' => 'paid', 'currency' => 'LKR', 'subtotal' => 0, 'discount_amount' => 0, 'total' => 0, 'period_start' => now()->startOfMonth(), 'period_end' => now()->endOfMonth(), 'due_at' => now()->startOfMonth(), 'paid_at' => now()->subDays(19)]);
        $this->upsert('subscription_items', ['subscription_id' => $subscription, 'subscription_invoice_id' => $invoice, 'description' => 'Starter plan'], ['quantity' => 1, 'unit_amount' => 0, 'total_amount' => 0]);
        $this->upsert('subscription_payments', ['subscription_invoice_id' => $invoice, 'provider_reference' => 'DEMO-SUB-PAY-001'], ['status' => 'succeeded', 'provider' => 'manual', 'currency' => 'LKR', 'amount' => 0, 'reconciled_at' => now(), 'metadata' => $this->json(['demo' => true])]);
        $this->upsert('subscription_usage', ['tenant_id' => $tenantId, 'metric' => 'students', 'period_start' => '2026-12-01'], ['quantity' => 6]);
        $this->upsert('school_subscriptions', ['school_id' => $schoolId], ['tenant_id' => $tenantId, 'plan_code' => 'starter', 'status' => 'active', 'limits' => $this->json(['students' => 500, 'users' => 50, 'branches' => 5]), 'starts_at' => now()->subDays(20)]);
    }

    /** @param array<string, mixed> $context */
    private function staff(array $context): void
    {
        $teacher = $context['users']['teacher'];
        $this->upsert('teacher_profiles', ['teacher_id' => $teacher->id], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'employee_number' => 'EMP-TEACH-001', 'designation' => 'Mathematics teacher', 'employment_type' => 'full_time', 'joined_on' => '2024-01-08', 'phone' => '+94 77 333 4444', 'address' => 'Colombo', 'bio' => 'Senior mathematics teacher.', 'status' => 'active', 'metadata' => $this->json(['demo' => true])]);
        $this->upsert('teacher_qualifications', ['teacher_id' => $teacher->id, 'qualification' => 'BSc in Mathematics'], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'institution' => 'University of Colombo', 'specialization' => 'Secondary mathematics', 'completed_year' => 2018, 'document_disk' => 'local', 'document_path' => 'demo/staff/teacher-degree.pdf', 'document_name' => 'teacher-degree.pdf', 'metadata' => $this->json(['demo' => true])]);
        $this->upsert('teacher_employment_records', ['teacher_id' => $teacher->id, 'job_title' => 'Mathematics teacher', 'started_on' => '2024-01-08'], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'department_id' => $context['department'], 'status' => 'active', 'notes' => 'Demo employment record.', 'metadata' => $this->json(['demo' => true])]);
    }

    /** @param array<string, mixed> $context */
    private function academic(array &$context): void
    {
        $classes = [];
        foreach ([['8', 'CLASS-08'], ['9', 'CLASS-09'], ['10', 'CLASS-10']] as [$name, $code]) {
            $classes[$name] = $this->upsert('academic_classes', ['school_id' => $context['school'], 'academic_year_id' => $context['year'], 'code' => $code], ['name' => $name, 'capacity' => 40, 'is_active' => true]);
        }
        $sections = [];
        foreach ($classes as $name => $classId) {
            foreach (['A', 'B'] as $section) {
                $sections[$name.'-'.$section] = $this->upsert('academic_sections', ['academic_class_id' => $classId, 'name' => $section], ['school_id' => $context['school'], 'room' => 'Room '.$name.$section, 'class_teacher_id' => $context['users']['teacher']->id, 'capacity' => 20]);
            }
        }
        $subjects = [];
        foreach ([['ENG', 'English'], ['MAT', 'Mathematics'], ['SCI', 'Science'], ['ICT', 'Information Technology']] as [$code, $name]) {
            $subjects[$code] = $this->upsert('subjects', ['school_id' => $context['school'], 'code' => $code], ['name' => $name, 'type' => 'core', 'maximum_marks' => 100, 'is_active' => true]);
        }
        foreach ($classes as $classId) {
            foreach ($subjects as $subjectId) {
                $this->upsert('subject_allocations', ['academic_class_id' => $classId, 'subject_id' => $subjectId], ['school_id' => $context['school'], 'teacher_id' => $context['users']['teacher']->id, 'periods_per_week' => 4]);
            }
        }
        $context['classes'] = $classes;
        $context['sections'] = $sections;
        $context['subjects'] = $subjects;
        $context['term'] = $this->upsert('academic_terms', ['academic_year_id' => $context['year'], 'name' => 'Term 1'], ['school_id' => $context['school'], 'starts_on' => '2026-01-01', 'ends_on' => '2026-04-30', 'status' => 'active']);
        foreach ([['School opening day', '2026-01-01', '2026-01-01', 'event'], ['Sinhala and Tamil New Year', '2026-04-13', '2026-04-14', 'holiday'], ['Mid-year break', '2026-08-10', '2026-08-14', 'holiday']] as [$name, $start, $end, $type]) {
            $this->upsert('academic_holidays', ['school_id' => $context['school'], 'name' => $name, 'starts_on' => $start], ['academic_year_id' => $context['year'], 'branch_id' => $context['branch'], 'ends_on' => $end, 'type' => $type, 'description' => 'Northbridge Academy calendar event']);
        }
        $context['curriculum'] = $this->upsert('curriculums', ['academic_year_id' => $context['year'], 'academic_class_id' => $classes['10'], 'name' => 'Core curriculum'], ['school_id' => $context['school'], 'subject_id' => $subjects['MAT'], 'description' => 'Structured learning plan.', 'is_active' => true]);
        foreach (['Foundations', 'Practice and application', 'Term review'] as $index => $title) {
            $this->upsert('syllabus_topics', ['curriculum_id' => $context['curriculum'], 'sequence' => $index + 1], ['school_id' => $context['school'], 'title' => $title, 'description' => 'Demo syllabus topic.', 'target_date' => '2026-0'.($index + 2).'-01', 'status' => $index === 0 ? 'completed' : 'pending']);
        }
    }

    /** @param array<string, mixed> $context */
    private function students(array &$context): void
    {
        $parent = $context['users']['parent'];
        $admin = $context['users']['school_admin'];
        $students = [];
        foreach ([
            ['STU-001', 'Aarav', 'Perera', '10', 'A', 1], ['STU-002', 'Maya', 'Fernando', '10', 'A', 2],
            ['STU-003', 'Noah', 'Silva', '10', 'B', 3], ['STU-004', 'Anika', 'Jayasinghe', '9', 'A', 4],
            ['STU-005', 'Ravi', 'Gunawardena', '9', 'B', 5], ['STU-006', 'Zara', 'Peris', '8', 'A', 6],
        ] as [$number, $first, $last, $class, $section, $roll]) {
            $student = $this->upsert('students', ['school_id' => $context['school'], 'admission_number' => $number], [
                'branch_id' => $context['branch'], 'academic_year_id' => $context['year'], 'first_name' => $first, 'last_name' => $last,
                'date_of_birth' => '2012-05-'.str_pad((string) ($roll + 10), 2, '0', STR_PAD_LEFT), 'gender' => $roll % 2 ? 'Male' : 'Female',
                'blood_group' => $roll % 2 ? 'O+' : 'B+', 'admission_date' => '2026-01-05', 'class_name' => $class, 'section' => $section,
                'roll_number' => $roll, 'status' => 'active', 'guardian_name' => $parent->name, 'guardian_phone' => '+94 77 000 0000',
                'guardian_email' => $parent->email, 'metadata' => $this->json(['demo' => true]),
            ]);
            $students[$number] = $student;
            $this->upsert('student_profiles', ['student_id' => $student], ['school_id' => $context['school'], 'national_id' => 'NIC-DEMO-'.$roll, 'preferred_name' => $first, 'nationality' => 'Sri Lankan', 'metadata' => $this->json(['demo' => true])]);
            $guardian = $this->upsert('guardians', ['school_id' => $context['school'], 'user_id' => $parent->id], ['name' => $parent->name, 'email' => $parent->email, 'phone' => '+94 77 000 0000', 'national_id' => 'PARENT-DEMO-001']);
            $this->upsert('student_guardians', ['student_id' => $student, 'guardian_id' => $guardian], ['school_id' => $context['school'], 'relationship' => 'Parent', 'is_primary' => true, 'authorized_for_portal' => true, 'receives_academic_notices' => true, 'receives_financial_notices' => true]);
            $this->upsert('student_enrollments', ['student_id' => $student, 'academic_year_id' => $context['year'], 'starts_on' => '2026-01-05'], ['school_id' => $context['school'], 'branch_id' => $context['branch'], 'class_name' => $class, 'section' => $section, 'roll_number' => $roll, 'status' => 'active', 'created_by' => $admin->id]);
            $this->upsert('student_addresses', ['student_id' => $student, 'type' => 'home'], ['school_id' => $context['school'], 'line_1' => '18 Lake View Road', 'city' => 'Colombo', 'region' => 'Western Province', 'postal_code' => '00700', 'country' => 'Sri Lanka', 'is_primary' => true]);
            $this->upsert('student_medical_records', ['student_id' => $student], ['school_id' => $context['school'], 'recorded_by' => $admin->id, 'allergies' => $roll === 2 ? 'Peanuts' : 'None reported', 'emergency_notes' => 'Contact the parent through the school office.']);
            $this->upsert('student_status_histories', ['student_id' => $student, 'to_status' => 'active'], ['school_id' => $context['school'], 'changed_by' => $admin->id, 'reason' => 'Initial demo enrollment']);
        }
        $this->upsert('student_documents', ['student_id' => $students['STU-001'], 'type' => 'birth_certificate'], ['school_id' => $context['school'], 'uploaded_by' => $admin->id, 'disk' => 'local', 'path' => 'demo/students/aarav-birth-certificate.pdf', 'original_name' => 'aarav-birth-certificate.pdf', 'mime_type' => 'application/pdf', 'size' => 128000]);
        $this->upsert('student_promotions', ['student_id' => $students['STU-001'], 'from_academic_year_id' => $context['year'], 'to_academic_year_id' => $context['year'], 'from_class_name' => '9', 'to_class_name' => '10'], ['school_id' => $context['school'], 'from_section' => 'A', 'to_section' => 'A', 'decision' => 'promoted', 'promoted_by' => $admin->id, 'promoted_at' => now()->subMonths(2)]);
        $this->upsert('student_transfers', ['student_id' => $students['STU-002'], 'from_branch_id' => $context['branch'], 'to_branch_id' => $context['branch'], 'status' => 'pending'], ['school_id' => $context['school'], 'from_school_id' => $context['school'], 'to_school_id' => $context['school'], 'to_academic_year_id' => $context['year'], 'to_class_name' => '10', 'to_section' => 'A', 'requested_by' => $context['users']['parent']->id, 'reason' => 'Demo branch transfer request.']);
        $this->assignStudentAccount($students['STU-001'], $context['users']['student']->id);
        $context['students'] = $students;
        $context['fee_structure'] = $this->feesStructure($context);
    }

    private function assignStudentAccount(int $studentId, int $userId): void
    {
        DB::transaction(function () use ($studentId, $userId): void {
            DB::table('students')
                ->where('user_id', $userId)
                ->where('id', '!=', $studentId)
                ->update(['user_id' => null, 'updated_at' => now()]);

            DB::table('students')
                ->where('id', $studentId)
                ->update(['user_id' => $userId, 'updated_at' => now()]);
        });
    }

    /** @param array<string, mixed> $context */
    private function feesStructure(array $context): int
    {
        $category = $this->upsert('fee_categories', ['school_id' => $context['school'], 'code' => 'TUITION'], ['branch_id' => $context['branch'], 'name' => 'Tuition fees', 'description' => 'Core tuition and school charges', 'is_active' => true]);
        $type = $this->upsert('fee_types', ['school_id' => $context['school'], 'code' => 'TERM-TUITION'], ['fee_category_id' => $category, 'name' => 'Term tuition', 'billing_cycle' => 'termly', 'default_amount' => 45000, 'is_optional' => false, 'is_active' => true]);
        $structure = $this->upsert('fee_structures', ['school_id' => $context['school'], 'code' => 'TUITION-2026'], ['branch_id' => $context['branch'], 'academic_year_id' => $context['year'], 'academic_class_id' => null, 'name' => '2026 Tuition structure', 'billing_cycle' => 'annual', 'status' => 'published', 'published_at' => now(), 'created_by' => $context['users']['school_admin']->id]);
        $this->upsert('fee_structure_items', ['fee_structure_id' => $structure, 'fee_type_id' => $type], ['school_id' => $context['school'], 'name' => 'Term tuition', 'amount' => 45000, 'is_optional' => false, 'sort_order' => 1, 'metadata' => $this->json(['currency' => 'LKR'])]);
        $this->upsert('fee_installments', ['fee_structure_id' => $structure, 'name' => 'Term 1'], ['school_id' => $context['school'], 'due_date' => '2026-02-15', 'amount' => 45000, 'percentage' => 33.33, 'sort_order' => 1]);

        return $structure;
    }

    /** @param array<string, mixed> $context */
    private function admissions(array $context): void
    {
        $application = $this->upsert('admission_applications', ['school_id' => $context['school'], 'application_number' => 'APP-2026-001'], [
            'branch_id' => $context['branch'], 'academic_year_id' => $context['year'], 'first_name' => 'Ishara', 'last_name' => 'Perera',
            'date_of_birth' => '2014-09-18', 'gender' => 'Female', 'class_name' => '8', 'guardian_name' => $context['users']['parent']->name,
            'guardian_phone' => '+94 77 000 0000', 'guardian_email' => $context['users']['parent']->email, 'status' => 'under_review',
            'payment_status' => 'paid', 'submitted_at' => now()->subDays(3), 'documents' => $this->json(['birth_certificate' => 'submitted']),
            'metadata' => $this->json(['submitted_from' => 'parent_portal']), 'form_data' => $this->json(['relationship' => 'Parent']),
            'guardian_user_id' => $context['users']['parent']->id, 'admission_fee_amount' => 2500, 'admission_fee_paid' => 2500, 'admission_fee_refunded' => 0,
            'required_document_types' => $this->json(['birth_certificate', 'guardian_id']),
        ]);
        $this->upsert('admission_number_sequences', ['school_id' => $context['school'], 'year' => 2026], ['last_application_number' => 1, 'last_student_number' => count($context['students'])]);
        $this->upsert('application_guardians', ['admission_application_id' => $application, 'email' => $context['users']['parent']->email], ['school_id' => $context['school'], 'name' => $context['users']['parent']->name, 'relationship' => 'Parent', 'phone' => '+94 77 000 0000', 'address' => 'Colombo', 'is_primary' => true]);
        $this->upsert('application_documents', ['admission_application_id' => $application, 'document_type' => 'birth_certificate'], ['school_id' => $context['school'], 'reviewed_by' => $context['users']['school_admin']->id, 'disk' => 'local', 'path' => 'demo/admissions/birth-certificate.pdf', 'original_name' => 'birth-certificate.pdf', 'mime_type' => 'application/pdf', 'size' => 128000, 'status' => 'approved', 'reviewed_at' => now()->subDay()]);
        $this->upsert('admission_assessments', ['admission_application_id' => $application, 'assessment_type' => 'Entrance interview'], ['school_id' => $context['school'], 'assessed_by' => $context['users']['school_admin']->id, 'scheduled_at' => now()->addDays(2), 'status' => 'scheduled', 'notes' => 'Bring the applicant and guardian.']);
        $this->upsert('admission_approvals', ['admission_application_id' => $application, 'decision' => 'pending'], ['school_id' => $context['school'], 'reviewed_by' => $context['users']['school_admin']->id, 'reason' => 'Application is awaiting the entrance interview.', 'decided_at' => null]);
        foreach ([['draft', 'submitted', $context['users']['parent']->id, 'Application submitted by parent.'], ['submitted', 'under_review', $context['users']['school_admin']->id, 'Admissions team started the review.']] as [$from, $to, $by, $note]) {
            $this->upsert('admission_status_histories', ['admission_application_id' => $application, 'to_status' => $to], ['school_id' => $context['school'], 'changed_by' => $by, 'from_status' => $from, 'note' => $note]);
        }
        $this->upsert('admission_fee_transactions', ['receipt_number' => 'ADM-FEE-2026-001'], ['school_id' => $context['school'], 'admission_application_id' => $application, 'processed_by' => $context['users']['school_admin']->id, 'type' => 'payment', 'amount' => 2500, 'payment_method' => 'online', 'reference' => 'DEMO-ADM-PAY-001', 'processed_at' => now()->subDays(3)]);
        $this->upsert('admission_enquiries', ['school_id' => $context['school'], 'name' => 'Kavindu Wijesinghe'], ['branch_id' => $context['branch'], 'guardian_name' => 'Nadeesha Wijesinghe', 'contact' => '+94 76 222 1111', 'class_name' => '9', 'source' => 'Website', 'follow_up_at' => now()->addDays(2), 'status' => 'follow_up', 'notes' => 'Interested in the 2026 academic intake.']);
        $this->upsert('admission_waiting_lists', ['admission_application_id' => $application], ['school_id' => $context['school'], 'branch_id' => $context['branch'], 'academic_year_id' => $context['year'], 'class_name' => '8', 'position' => 1, 'status' => 'waiting', 'entered_at' => now()->subDay()]);
    }

    /** @param array<string, mixed> $context */
    private function attendance(array $context): void
    {
        $session = $this->upsert('attendance_sessions', ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'session_date' => '2026-12-10', 'class_name' => '10', 'section' => 'A', 'period' => 'full-day', 'subject_key' => 0, 'session_type' => 'student'], ['branch_id' => $context['branch'], 'subject_id' => null, 'workflow_status' => 'approved', 'submitted_by' => $context['users']['teacher']->id, 'submitted_at' => now()->subDay(), 'approved_by' => $context['users']['school_admin']->id, 'approved_at' => now()->subDay(), 'created_by' => $context['users']['teacher']->id]);
        foreach (array_values($context['students']) as $index => $student) {
            $this->upsert('student_attendance', ['tenant_id' => $context['tenant'], 'student_id' => $student, 'attendance_session_id' => $session], ['school_id' => $context['school'], 'branch_id' => $context['branch'], 'status' => $index === 2 ? 'late' : ($index === 4 ? 'leave' : 'present'), 'arrival_time' => $index === 2 ? '08:20:00' : '08:00:00', 'departure_time' => '14:30:00', 'approval_status' => 'approved', 'marked_by' => $context['users']['teacher']->id]);
        }
        $this->upsert('attendance_records', ['student_id' => $context['students']['STU-001'], 'attendance_date' => '2026-12-10', 'period' => 'full-day'], ['school_id' => $context['school'], 'branch_id' => $context['branch'], 'academic_year_id' => $context['year'], 'status' => 'present', 'workflow_status' => 'approved', 'remarks' => 'Demo daily attendance.', 'submitted_by' => $context['users']['teacher']->id, 'approved_by' => $context['users']['school_admin']->id, 'submitted_at' => now()->subDay(), 'approved_at' => now()->subDay()]);
        $this->upsert('employee_attendance', ['tenant_id' => $context['tenant'], 'employee_id' => $context['users']['teacher']->id, 'attendance_session_id' => $session], ['school_id' => $context['school'], 'status' => 'present', 'arrival_time' => '07:45:00', 'departure_time' => '15:00:00', 'marked_by' => $context['users']['school_admin']->id]);
        $lateAttendance = DB::table('student_attendance')->where('attendance_session_id', $session)->where('status', 'late')->value('id');
        if ($lateAttendance) {
            $this->upsert('attendance_corrections', ['student_attendance_id' => $lateAttendance, 'requested_by' => $context['users']['parent']->id], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'requested_status' => 'present', 'reason' => 'Arrival was recorded late by mistake.', 'status' => 'pending']);
            $this->upsert('attendance_notification_logs', ['student_attendance_id' => $lateAttendance, 'recipient_user_id' => $context['users']['parent']->id, 'channel' => 'portal'], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'recipient' => $context['users']['parent']->email, 'status' => 'sent', 'sent_at' => now()->subHours(3)]);
        }
        $this->upsert('attendance_policies', ['school_id' => $context['school']], ['tenant_id' => $context['tenant'], 'working_days' => $this->json(['monday', 'tuesday', 'wednesday', 'thursday', 'friday']), 'holidays' => $this->json(['2026-04-13', '2026-04-14']), 'late_after' => '08:15:00', 'early_before' => '14:15:00', 'late_counts_as_present' => true, 'half_day_credit' => 0.5]);
        $this->upsert('leave_applications', ['tenant_id' => $context['tenant'], 'student_id' => array_values($context['students'])[4], 'starts_on' => '2026-12-10'], ['school_id' => $context['school'], 'ends_on' => '2026-12-10', 'leave_type' => 'Family leave', 'reason' => 'Family appointment', 'status' => 'approved', 'reviewed_by' => $context['users']['school_admin']->id, 'reviewed_at' => now()->subDay(), 'review_note' => 'Approved by school administration.']);
    }

    /** @param array<string, mixed> $context */
    private function timetable(array $context): void
    {
        $classroom = $this->upsert('classrooms', ['school_id' => $context['school'], 'code' => 'SCI-01'], ['branch_id' => $context['branch'], 'name' => 'Science Lab', 'capacity' => 40, 'building' => 'Academic Block', 'is_active' => true]);
        $periods = [];
        foreach ([['Period 1', '08:00:00', '08:45:00'], ['Period 2', '08:50:00', '09:35:00'], ['Period 3', '09:50:00', '10:35:00']] as $number => [$name, $start, $end]) {
            $periods[$number + 1] = $this->upsert('periods', ['school_id' => $context['school'], 'branch_id' => $context['branch'], 'period_number' => $number + 1], ['name' => $name, 'starts_at' => $start, 'ends_at' => $end, 'is_break' => false, 'is_active' => true]);
        }
        $template = $this->upsert('timetable_templates', ['school_id' => $context['school'], 'name' => 'Standard weekday timetable'], ['branch_id' => $context['branch'], 'academic_year_id' => $context['year'], 'description' => 'Demo timetable template.', 'configuration' => $this->json(['days' => 5, 'periods' => 6]), 'status' => 'active', 'created_by' => $context['users']['school_admin']->id, 'is_active' => true]);
        $timetable = $this->upsert('timetables', ['school_id' => $context['school'], 'academic_year_id' => $context['year'], 'name' => '2026 Main timetable'], ['branch_id' => $context['branch'], 'timetable_template_id' => $template, 'status' => 'published', 'version' => 1, 'effective_from' => '2026-01-05', 'effective_to' => '2026-12-18', 'metadata' => $this->json(['conflict_check' => 'passed']), 'created_by' => $context['users']['school_admin']->id, 'updated_by' => $context['users']['school_admin']->id, 'published_by' => $context['users']['school_admin']->id, 'published_at' => now()->subDays(10)]);
        $entry = $this->upsert('timetable_entries', ['timetable_id' => $timetable, 'academic_class_id' => $context['classes']['10'], 'section_id' => $context['sections']['10-A'], 'period_id' => $periods[1], 'day_of_week' => 1], ['school_id' => $context['school'], 'branch_id' => $context['branch'], 'subject_id' => $context['subjects']['MAT'], 'teacher_id' => $context['users']['teacher']->id, 'classroom_id' => $classroom, 'entry_type' => 'lesson', 'notes' => 'Bring exercise books.']);
        $this->upsert('teacher_availability', ['school_id' => $context['school'], 'teacher_id' => $context['users']['teacher']->id, 'day_of_week' => 1, 'period_id' => $periods[1]], ['branch_id' => $context['branch'], 'starts_at' => '08:00:00', 'ends_at' => '08:45:00', 'is_available' => true]);
        $this->upsert('teacher_substitutions', ['timetable_entry_id' => $entry, 'substitution_date' => '2026-12-15'], ['school_id' => $context['school'], 'branch_id' => $context['branch'], 'original_teacher_id' => $context['users']['teacher']->id, 'substitute_teacher_id' => $context['users']['principal']->id, 'reason' => 'Teacher training day', 'status' => 'approved', 'assigned_by' => $context['users']['school_admin']->id, 'approved_by' => $context['users']['school_admin']->id, 'approved_at' => now()->subDays(2)]);
        $this->upsert('timetable_versions', ['timetable_id' => $timetable, 'version' => 1], ['school_id' => $context['school'], 'branch_id' => $context['branch'], 'snapshot' => $this->json(['entries' => [$entry]]), 'change_summary' => 'Initial published timetable.', 'published_by' => $context['users']['school_admin']->id, 'published_at' => now()->subDays(10)]);
    }

    /** @param array<string, mixed> $context */
    private function learning(array $context): void
    {
        $assignment = $this->upsert('assignments', ['school_id' => $context['school'], 'title' => 'Term 1 problem set'], ['tenant_id' => $context['tenant'], 'branch_id' => $context['branch'], 'academic_year_id' => $context['year'], 'academic_class_id' => $context['classes']['10'], 'academic_section_id' => $context['sections']['10-A'], 'subject_id' => $context['subjects']['MAT'], 'teacher_id' => $context['users']['teacher']->id, 'created_by' => $context['users']['teacher']->id, 'published_by' => $context['users']['teacher']->id, 'description' => 'Complete the first ten questions.', 'instructions' => 'Upload written work before the due date.', 'assignment_type' => 'homework', 'status' => 'published', 'assigned_at' => now()->subDays(5), 'due_at' => now()->addDays(4), 'allow_late_submissions' => true, 'max_marks' => 20, 'feedback_published' => true, 'published_at' => now()->subDays(5)]);
        $submission = $this->upsert('assignment_submissions', ['assignment_id' => $assignment, 'student_id' => $context['students']['STU-001']], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'content' => 'Completed problem set uploaded by the student.', 'status' => 'submitted', 'attempt' => 1, 'is_late' => false, 'submitted_at' => now()->subDay(), 'metadata' => $this->json(['demo' => true])]);
        $this->upsert('assignment_attachments', ['assignment_id' => $assignment, 'submission_id' => $submission, 'original_name' => 'problem-set.pdf'], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'uploaded_by' => $context['users']['student']->id, 'disk' => 'local', 'path' => 'demo/assignments/problem-set.pdf', 'mime_type' => 'application/pdf', 'size' => 180000, 'processing_status' => 'completed']);
        $this->upsert('assignment_evaluations', ['submission_id' => $submission], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'assignment_id' => $assignment, 'evaluator_id' => $context['users']['teacher']->id, 'marks' => 17, 'feedback' => 'Good work.', 'status' => 'published', 'evaluated_at' => now()->subHours(4), 'published_at' => now()->subHours(3)]);
        $course = $this->upsert('courses', ['school_id' => $context['school'], 'code' => 'MATH-101'], ['tenant_id' => $context['tenant'], 'branch_id' => $context['branch'], 'academic_year_id' => $context['year'], 'created_by' => $context['users']['teacher']->id, 'published_by' => $context['users']['teacher']->id, 'title' => 'Mathematics foundations', 'description' => 'Self-paced mathematics lessons.', 'status' => 'published', 'visibility' => 'school', 'publish_at' => now()->subDays(8), 'published_at' => now()->subDays(8)]);
        $module = $this->upsert('course_modules', ['course_id' => $course, 'sort_order' => 1], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'title' => 'Ratios and proportions', 'description' => 'Build confidence with ratios.', 'status' => 'published']);
        $lesson = $this->upsert('lessons', ['course_module_id' => $module, 'sort_order' => 1], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'course_id' => $course, 'title' => 'Introduction to ratios', 'description' => 'Comparing quantities.', 'content' => 'Ratios compare two quantities using the same unit.', 'lesson_type' => 'text', 'media_processing_status' => 'ready', 'duration_minutes' => 25, 'status' => 'published', 'published_at' => now()->subDays(7)]);
        $this->upsert('course_enrollments', ['course_id' => $course, 'student_id' => $context['students']['STU-001']], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'enrolled_by' => $context['users']['teacher']->id, 'status' => 'active', 'enrolled_at' => now()->subDays(7)]);
        $this->upsert('lesson_progress', ['lesson_id' => $lesson, 'student_id' => $context['students']['STU-001']], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'course_id' => $course, 'status' => 'completed', 'progress_percent' => 100, 'started_at' => now()->subDays(6), 'completed_at' => now()->subDays(5), 'last_accessed_at' => now()->subDay()]);
        $bank = $this->upsert('question_banks', ['school_id' => $context['school'], 'code' => 'MATH-BANK'], ['tenant_id' => $context['tenant'], 'created_by' => $context['users']['teacher']->id, 'subject_id' => $context['subjects']['MAT'], 'academic_class_id' => $context['classes']['10'], 'name' => 'Mathematics question bank', 'description' => 'Demo assessment questions.', 'status' => 'active']);
        $context['question_bank'] = $bank;
        $this->upsert('lesson_plans', ['school_id' => $context['school'], 'academic_class_id' => $context['classes']['10'], 'subject_id' => $context['subjects']['MAT'], 'plan_date' => '2026-12-10'], ['tenant_id' => $context['tenant'], 'academic_year_id' => $context['year'], 'academic_section_id' => $context['sections']['10-A'], 'teacher_id' => $context['users']['teacher']->id, 'created_by' => $context['users']['teacher']->id, 'title' => 'Ratios and proportions', 'week_start' => '2026-12-07', 'week_end' => '2026-12-11', 'objectives' => 'Compare quantities using equivalent ratios.', 'activities' => 'Worked examples and paired practice.', 'resources' => 'Textbook and exercise sheet.', 'status' => 'published', 'metadata' => $this->json(['demo' => true])]);
        $this->upsert('study_materials', ['school_id' => $context['school'], 'academic_class_id' => $context['classes']['10'], 'title' => 'Ratio practice sheet'], ['tenant_id' => $context['tenant'], 'academic_year_id' => $context['year'], 'academic_section_id' => $context['sections']['10-A'], 'subject_id' => $context['subjects']['MAT'], 'teacher_id' => $context['users']['teacher']->id, 'uploaded_by' => $context['users']['teacher']->id, 'description' => 'Printable ratio exercises.', 'disk' => 'local', 'path' => 'demo/materials/ratio-practice.pdf', 'original_name' => 'ratio-practice.pdf', 'mime_type' => 'application/pdf', 'size' => 90000, 'status' => 'published', 'metadata' => $this->json(['demo' => true])]);
        $this->upsert('parent_meetings', ['student_id' => $context['students']['STU-001'], 'parent_id' => $context['users']['parent']->id, 'teacher_id' => $context['users']['teacher']->id, 'scheduled_at' => '2026-12-16 10:00:00'], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'duration_minutes' => 30, 'mode' => 'video', 'status' => 'confirmed', 'purpose' => 'Term progress review', 'notes' => 'Discuss mathematics progress and study plan.']);
        $quiz = $this->upsert('quizzes', ['school_id' => $context['school'], 'title' => 'Ratios checkpoint'], ['tenant_id' => $context['tenant'], 'course_id' => $course, 'course_module_id' => $module, 'lesson_id' => $lesson, 'created_by' => $context['users']['teacher']->id, 'published_by' => $context['users']['teacher']->id, 'description' => 'Short ratios knowledge check.', 'status' => 'published', 'attempts_allowed' => 2, 'time_limit_minutes' => 15, 'pass_percentage' => 50, 'evaluation_policy' => 'immediate', 'show_correct_answers' => true, 'published_at' => now()->subDays(4), 'metadata' => $this->json(['demo' => true])]);
        $question = $this->upsert('questions', ['question_bank_id' => $bank, 'sort_order' => 1], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'quiz_id' => $quiz, 'question_type' => 'single_choice', 'prompt' => 'What is the simplest form of 2:4?', 'marks' => 1, 'evaluation_mode' => 'automatic', 'answer_key' => $this->json(['option' => '1:2'])]);
        $correctOption = $this->upsert('question_options', ['question_id' => $question, 'sort_order' => 1], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'option_text' => '1:2', 'is_correct' => true]);
        $this->upsert('question_options', ['question_id' => $question, 'sort_order' => 2], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'option_text' => '2:1', 'is_correct' => false]);
        $attempt = $this->upsert('quiz_attempts', ['quiz_id' => $quiz, 'student_id' => $context['students']['STU-001'], 'attempt_number' => 1], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'status' => 'submitted', 'started_at' => now()->subDays(2), 'submitted_at' => now()->subDays(2), 'evaluated_at' => now()->subDays(2), 'score' => 1, 'percentage' => 100, 'passed' => true, 'feedback' => 'Excellent work.', 'metadata' => $this->json(['demo' => true])]);
        $this->upsert('quiz_answers', ['quiz_attempt_id' => $attempt, 'question_id' => $question], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'selected_option_id' => $correctOption, 'answer_text' => null, 'marks_awarded' => 1, 'is_correct' => true, 'evaluation_status' => 'evaluated', 'feedback' => 'Correct answer.']);
    }

    /** @param array<string, mixed> $context */
    private function examinations(array $context): void
    {
        $type = $this->upsert('exam_types', ['school_id' => $context['school'], 'code' => 'TERM1'], ['tenant_id' => $context['tenant'], 'name' => 'Term examination', 'description' => 'School term assessment', 'is_supplementary' => false, 'is_active' => true]);
        $grading = $this->upsert('grading_systems', ['school_id' => $context['school'], 'code' => 'PERCENTAGE'], ['tenant_id' => $context['tenant'], 'name' => 'Percentage grading', 'pass_percentage' => 40, 'is_default' => true]);
        foreach ([['A', 75, 100, 4], ['B', 60, 74.99, 3], ['C', 40, 59.99, 2], ['F', 0, 39.99, 0]] as $sort => [$grade, $minimum, $maximum, $point]) {
            $this->upsert('grade_ranges', ['grading_system_id' => $grading, 'grade' => $grade], ['minimum_percentage' => $minimum, 'maximum_percentage' => $maximum, 'grade_point' => $point, 'result_status' => $grade === 'F' ? 'fail' : 'pass', 'sort_order' => $sort + 1]);
        }
        $exam = $this->upsert('exams', ['school_id' => $context['school'], 'academic_year_id' => $context['year'], 'code' => 'TERM1-2026'], ['tenant_id' => $context['tenant'], 'branch_id' => $context['branch'], 'academic_term_id' => $context['term'], 'exam_type_id' => $type, 'grading_system_id' => $grading, 'name' => 'Term 1 examination', 'starts_on' => '2026-04-20', 'ends_on' => '2026-04-30', 'status' => 'published', 'created_by' => $context['users']['school_admin']->id, 'approved_by' => $context['users']['school_admin']->id, 'published_by' => $context['users']['school_admin']->id, 'approved_at' => now()->subMonths(7), 'result_published_at' => now()->subMonths(6)]);
        $examSubject = $this->upsert('exam_subjects', ['exam_id' => $exam, 'subject_id' => $context['subjects']['MAT'], 'academic_class_id' => $context['classes']['10'], 'academic_section_id' => $context['sections']['10-A']], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'maximum_marks' => 100, 'minimum_marks' => 40, 'sort_order' => 1]);
        $assessment = $this->upsert('exam_assessments', ['exam_subject_id' => $examSubject, 'code' => 'WRITTEN'], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'exam_id' => $exam, 'name' => 'Written paper', 'assessment_type' => 'external', 'maximum_marks' => 100, 'minimum_marks' => 40, 'weightage' => 100, 'is_required' => true, 'sort_order' => 1]);
        $this->upsert('exam_schedules', ['exam_subject_id' => $examSubject, 'exam_date' => '2026-04-22'], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'exam_id' => $exam, 'exam_date' => '2026-04-22', 'starts_at' => '09:00:00', 'ends_at' => '11:00:00', 'duration_minutes' => 120, 'room' => 'Exam Hall 1']);
        $this->upsert('student_marks', ['exam_assessment_id' => $assessment, 'student_id' => $context['students']['STU-001']], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'exam_id' => $exam, 'exam_subject_id' => $examSubject, 'marks' => 82, 'status' => 'entered', 'verification_status' => 'verified', 'entered_by' => $context['users']['teacher']->id, 'verified_by' => $context['users']['school_admin']->id, 'verified_at' => now()->subMonths(6)]);
        $this->upsert('mark_approvals', ['exam_id' => $exam, 'exam_subject_id' => $examSubject], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'status' => 'approved', 'submitted_by' => $context['users']['teacher']->id, 'reviewed_by' => $context['users']['school_admin']->id, 'reviewed_at' => now()->subMonths(6), 'note' => 'Marks verified and approved.']);
        $result = $this->upsert('student_results', ['exam_id' => $exam, 'student_id' => $context['students']['STU-001']], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'academic_year_id' => $context['year'], 'status' => 'published', 'result_status' => 'pass', 'total_marks' => 82, 'maximum_marks' => 100, 'percentage' => 82, 'gpa' => 4, 'grade' => 'A', 'revision' => 1, 'calculated_at' => now()->subMonths(6), 'approved_by' => $context['users']['school_admin']->id, 'published_by' => $context['users']['school_admin']->id, 'approved_at' => now()->subMonths(6), 'published_at' => now()->subMonths(6)]);
        $item = $this->upsert('result_items', ['student_result_id' => $result, 'exam_subject_id' => $examSubject], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'subject_id' => $context['subjects']['MAT'], 'marks' => 82, 'maximum_marks' => 100, 'percentage' => 82, 'grade_point' => 4, 'grade' => 'A', 'result_status' => 'pass']);
        $this->upsert('report_cards', ['exam_id' => $exam, 'student_id' => $context['students']['STU-001'], 'revision' => 1], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'student_result_id' => $result, 'status' => 'published', 'file_path' => 'demo/reports/term-1-report-card.pdf', 'generated_by' => $context['users']['school_admin']->id, 'generated_at' => now()->subMonths(6), 'published_at' => now()->subMonths(6)]);
        $this->upsert('revaluation_requests', ['exam_id' => $exam, 'student_id' => $context['students']['STU-001'], 'student_result_id' => $result], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'result_item_id' => $item, 'reason' => 'Demo revaluation request.', 'requested_marks' => 85, 'status' => 'pending', 'requested_by' => $context['users']['parent']->id]);
    }

    /** @param array<string, mixed> $context */
    private function finance(array $context): void
    {
        $school = $context['school'];
        $accountant = $context['users']['accountant']->id;
        $invoice = $this->upsert('fee_invoices', ['school_id' => $school, 'invoice_number' => 'INV-2026-0001'], ['branch_id' => $context['branch'], 'academic_year_id' => $context['year'], 'student_id' => $context['students']['STU-001'], 'due_date' => '2026-02-15', 'subtotal' => 45000, 'discount' => 500, 'total' => 44500, 'amount_paid' => 44500, 'status' => 'paid', 'items' => $this->json([['name' => 'Term tuition', 'amount' => 45000]])]);
        $feeType = DB::table('fee_types')->where('school_id', $school)->where('code', 'TERM-TUITION')->value('id');
        $feeItem = DB::table('fee_structure_items')->where('fee_structure_id', $context['fee_structure'])->value('id');
        $assignment = $this->upsert('student_fee_assignments', ['student_id' => $context['students']['STU-001'], 'fee_structure_id' => $context['fee_structure'], 'academic_year_id' => $context['year']], ['school_id' => $school, 'branch_id' => $context['branch'], 'status' => 'active', 'discount_amount' => 500, 'assigned_by' => $accountant]);
        $installment = DB::table('fee_installments')->where('fee_structure_id', $context['fee_structure'])->value('id');
        $this->upsert('fee_invoice_items', ['fee_invoice_id' => $invoice, 'description' => 'Term tuition'], ['school_id' => $school, 'fee_type_id' => $feeType, 'fee_structure_item_id' => $feeItem, 'student_fee_assignment_id' => $assignment, 'fee_installment_id' => $installment, 'amount' => 45000, 'discount_amount' => 500, 'net_amount' => 44500]);
        $this->upsert('fee_transactions', ['school_id' => $school, 'receipt_number' => 'REC-2026-0001'], ['fee_invoice_id' => $invoice, 'amount' => 44500, 'payment_method' => 'bank_transfer', 'reference' => 'DEMO-FEE-PAY-001', 'paid_at' => now()->subDays(20), 'received_by' => $accountant]);
        $this->upsert('fee_discounts', ['school_id' => $school, 'name' => 'Early payment discount'], ['student_id' => $context['students']['STU-001'], 'fee_invoice_id' => $invoice, 'discount_type' => 'fixed', 'value' => 500, 'amount' => 500, 'reason' => 'Early payment incentive', 'status' => 'approved', 'approved_by' => $accountant, 'approved_at' => now()->subDays(20), 'created_by' => $accountant]);
        $this->upsert('fee_penalties', ['school_id' => $school, 'fee_invoice_id' => $invoice, 'name' => 'Late fee'], ['amount' => 0, 'applied_on' => '2026-02-16', 'reason' => 'No penalty applied.', 'status' => 'waived', 'created_by' => $accountant]);
        $this->upsert('fee_adjustments', ['school_id' => $school, 'fee_invoice_id' => $invoice, 'adjustment_type' => 'discount'], ['amount' => 500, 'reason' => 'Early payment adjustment.', 'status' => 'approved', 'approved_by' => $accountant, 'approved_at' => now()->subDays(20), 'created_by' => $accountant]);
        $this->upsert('fee_credit_notes', ['school_id' => $school, 'credit_note_number' => 'CN-2026-0001'], ['fee_invoice_id' => $invoice, 'amount' => 500, 'reason' => 'Demo fee credit note.', 'status' => 'issued', 'issued_by' => $accountant, 'applied_at' => now()->subDays(20)]);
        $this->upsert('scholarships', ['school_id' => $school, 'student_id' => $context['students']['STU-001'], 'name' => 'Merit scholarship'], ['branch_id' => $context['branch'], 'academic_year_id' => $context['year'], 'discount_type' => 'percentage', 'discount_value' => 10, 'status' => 'approved', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'approved_by' => $context['users']['school_admin']->id, 'created_by' => $accountant]);
        $financialYear = $this->upsert('financial_years', ['school_id' => $school, 'name' => 'FY 2026'], ['starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'is_current' => true]);
        $period = $this->upsert('accounting_periods', ['school_id' => $school, 'financial_year_id' => $financialYear, 'name' => 'December 2026'], ['starts_on' => '2026-12-01', 'ends_on' => '2026-12-31', 'status' => 'open']);
        $group = $this->upsert('account_groups', ['school_id' => $school, 'code' => 'INCOME'], ['name' => 'Income', 'account_type' => 'income', 'normal_balance' => 'credit', 'is_system' => true, 'is_active' => true]);
        $account = $this->upsert('chart_of_accounts', ['school_id' => $school, 'code' => '4100'], ['account_group_id' => $group, 'name' => 'Tuition income', 'account_type' => 'income', 'normal_balance' => 'credit', 'is_system' => true, 'is_active' => true]);
        $assetGroup = $this->upsert('account_groups', ['school_id' => $school, 'code' => 'ASSET'], ['name' => 'Assets', 'account_type' => 'asset', 'normal_balance' => 'debit', 'is_system' => true, 'is_active' => true]);
        $cashAccount = $this->upsert('chart_of_accounts', ['school_id' => $school, 'code' => '1100'], ['account_group_id' => $assetGroup, 'name' => 'School bank account', 'account_type' => 'asset', 'normal_balance' => 'debit', 'is_system' => true, 'is_active' => true]);
        $incomeCategory = $this->upsert('income_categories', ['school_id' => $school, 'code' => 'TUITION'], ['chart_of_account_id' => $account, 'name' => 'Tuition income', 'is_active' => true]);
        $expenseCategory = $this->upsert('expense_categories', ['school_id' => $school, 'code' => 'SUPPLIES'], ['chart_of_account_id' => $cashAccount, 'name' => 'School supplies', 'description' => 'Teaching and classroom supplies.', 'is_active' => true]);
        $journal = $this->upsert('journal_entries', ['school_id' => $school, 'entry_number' => 'JE-2026-0001'], ['financial_year_id' => $financialYear, 'accounting_period_id' => $period, 'sequence' => 1, 'entry_date' => '2026-12-10', 'description' => 'Demo tuition receipt', 'reference_type' => 'fee_invoice', 'reference_id' => $invoice, 'status' => 'posted', 'created_by' => $accountant, 'posted_by' => $accountant, 'posted_at' => now()->subDays(20)]);
        $this->upsert('journal_entry_lines', ['school_id' => $school, 'journal_entry_id' => $journal, 'chart_of_account_id' => $account], ['description' => 'Tuition income', 'debit_minor' => 0, 'credit_minor' => 4450000]);
        $this->upsert('journal_entry_lines', ['school_id' => $school, 'journal_entry_id' => $journal, 'chart_of_account_id' => $cashAccount], ['description' => 'Tuition received', 'debit_minor' => 4450000, 'credit_minor' => 0]);
        $this->upsert('income_records', ['school_id' => $school, 'income_number' => 'INC-2026-0001'], ['branch_id' => $context['branch'], 'income_category_id' => $incomeCategory, 'journal_entry_id' => $journal, 'source' => 'Tuition fees', 'description' => 'Term 1 tuition collection', 'amount_minor' => 4450000, 'currency' => 'LKR', 'income_date' => '2026-02-10', 'status' => 'posted', 'created_by' => $accountant, 'received_by' => $accountant]);
        $gateway = $this->upsert('payment_gateway_accounts', ['school_id' => $school, 'account_key' => 'demo-manual'], ['branch_id' => $context['branch'], 'provider' => 'manual', 'display_name' => 'Manual school payments', 'mode' => 'live', 'is_active' => true, 'settings' => $this->json(['demo' => true])]);
        $payment = $this->upsert('payments', ['school_id' => $school, 'payment_number' => 'PAY-2026-0001'], ['branch_id' => $context['branch'], 'student_id' => $context['students']['STU-001'], 'fee_invoice_id' => $invoice, 'payment_gateway_account_id' => $gateway, 'idempotency_key' => 'demo-fee-payment-2026-0001', 'provider' => 'manual', 'payment_method' => 'offline', 'currency' => 'LKR', 'amount_minor' => 4450000, 'status' => 'succeeded', 'transaction_reference' => 'DEMO-FEE-PAY-001', 'initiated_by' => $accountant, 'confirmed_by' => $accountant, 'initiated_at' => now()->subDays(20), 'confirmed_at' => now()->subDays(20)]);
        $this->upsert('payment_attempts', ['school_id' => $school, 'payment_id' => $payment, 'attempt_number' => 1], ['payment_gateway_account_id' => $gateway, 'gateway_order_id' => 'DEMO-GATEWAY-ORDER-001', 'amount_minor' => 4450000, 'currency' => 'LKR', 'status' => 'succeeded', 'request_payload' => $this->json(['demo' => true]), 'response_payload' => $this->json(['status' => 'ok']), 'started_at' => now()->subDays(20), 'completed_at' => now()->subDays(20)]);
        $this->upsert('payment_transactions', ['school_id' => $school, 'provider' => 'manual', 'provider_transaction_id' => 'DEMO-PROVIDER-TX-001'], ['payment_id' => $payment, 'transaction_type' => 'charge', 'transaction_reference' => 'DEMO-FEE-PAY-001', 'amount_minor' => 4450000, 'currency' => 'LKR', 'status' => 'succeeded', 'raw_payload' => $this->json(['demo' => true]), 'processed_at' => now()->subDays(20)]);
        $this->upsert('payment_allocations', ['payment_id' => $payment, 'fee_invoice_id' => $invoice], ['school_id' => $school, 'amount_minor' => 4450000, 'allocation_type' => 'invoice', 'allocated_by' => $accountant, 'allocated_at' => now()->subDays(20), 'metadata' => $this->json(['demo' => true])]);
        $this->upsert('payment_receipts', ['school_id' => $school, 'receipt_number' => 'PAY-REC-2026-0001'], ['payment_id' => $payment, 'fee_invoice_id' => $invoice, 'amount_minor' => 4450000, 'currency' => 'LKR', 'issued_at' => now()->subDays(20), 'issued_by' => $accountant, 'metadata' => $this->json(['demo' => true])]);
        $this->upsert('payment_webhook_events', ['provider' => 'manual', 'event_id' => 'DEMO-WEBHOOK-001'], ['school_id' => $school, 'payment_gateway_account_id' => $gateway, 'event_type' => 'payment.succeeded', 'signature' => 'demo-signature', 'payload' => $this->json(['payment_id' => $payment]), 'status' => 'processed', 'attempts' => 1, 'received_at' => now()->subDays(20), 'processed_at' => now()->subDays(20)]);
        $refundRequest = $this->upsert('refund_requests', ['school_id' => $school, 'payment_id' => $payment, 'amount_minor' => 50000], ['currency' => 'LKR', 'reason' => 'Demo partial refund request.', 'status' => 'approved', 'requested_by' => $context['users']['parent']->id, 'approved_by' => $accountant, 'approved_at' => now()->subDays(5), 'decision_reason' => 'Approved by finance.', 'metadata' => $this->json(['demo' => true])]);
        $this->upsert('refunds', ['school_id' => $school, 'refund_number' => 'REF-2026-0001'], ['payment_id' => $payment, 'refund_request_id' => $refundRequest, 'amount_minor' => 50000, 'currency' => 'LKR', 'provider' => 'manual', 'provider_refund_id' => 'DEMO-REFUND-001', 'status' => 'succeeded', 'processed_by' => $accountant, 'processed_at' => now()->subDays(4), 'metadata' => $this->json(['demo' => true])]);
        $this->upsert('payment_reconciliations', ['school_id' => $school, 'provider' => 'manual', 'external_reference' => 'DEMO-STATEMENT-001'], ['payment_id' => $payment, 'statement_date' => '2026-02-10', 'amount_minor' => 4450000, 'currency' => 'LKR', 'status' => 'matched', 'matched_by' => $accountant, 'matched_at' => now()->subDays(19), 'notes' => 'Matched against demo bank statement.', 'raw_payload' => $this->json(['demo' => true])]);
        $this->upsert('expenses', ['school_id' => $school, 'expense_number' => 'EXP-2026-0001'], ['branch_id' => $context['branch'], 'expense_category_id' => $expenseCategory, 'vendor_name' => 'Demo stationery vendor', 'description' => 'Classroom stationery purchase.', 'amount_minor' => 125000, 'currency' => 'LKR', 'expense_date' => '2026-02-12', 'status' => 'approved', 'attachments' => $this->json(['demo/expenses/stationery.pdf']), 'created_by' => $accountant, 'approved_by' => $accountant, 'approved_at' => now()->subDays(18)]);
        $bankAccount = $this->upsert('bank_accounts', ['school_id' => $school, 'name' => 'Demo operating account'], ['chart_of_account_id' => $cashAccount, 'bank_name' => 'Demo Bank', 'account_number' => 'encrypted-demo-account', 'currency' => 'LKR', 'opening_balance_minor' => 10000000, 'is_active' => true]);
        $reconciliation = $this->upsert('bank_reconciliations', ['bank_account_id' => $bankAccount, 'statement_starts_on' => '2026-02-01', 'statement_ends_on' => '2026-02-28'], ['school_id' => $school, 'opening_balance_minor' => 10000000, 'closing_balance_minor' => 14350000, 'matched_count' => 1, 'unmatched_amount_minor' => 0, 'status' => 'completed', 'created_by' => $accountant, 'completed_by' => $accountant, 'completed_at' => now()->subDays(18)]);
        $this->upsert('bank_transactions', ['bank_account_id' => $bankAccount, 'external_id' => 'DEMO-BANK-TX-001'], ['school_id' => $school, 'bank_reconciliation_id' => $reconciliation, 'journal_entry_line_id' => null, 'transaction_date' => '2026-02-10', 'reference' => 'DEMO-FEE-PAY-001', 'description' => 'Term tuition deposit', 'amount_minor' => 4450000, 'direction' => 'credit', 'status' => 'matched', 'source' => 'statement', 'raw_payload' => $this->json(['demo' => true])]);
        $this->upsert('budgets', ['financial_year_id' => $financialYear, 'accounting_period_id' => $period, 'chart_of_account_id' => $account], ['school_id' => $school, 'allocated_amount_minor' => 5000000, 'spent_amount_minor' => 125000, 'currency' => 'LKR', 'status' => 'approved', 'notes' => 'Demo academic materials budget.']);
    }

    /** @param array<string, mixed> $context */
    private function marketplace(array $context): void
    {
        $vendorUser = $context['users']['vendor'];
        $vendor = $this->upsert('vendors', ['user_id' => $vendorUser->id], ['business_name' => 'Larevion Demo Supplies', 'slug' => 'larevion-demo-supplies', 'email' => $vendorUser->email, 'phone' => '+94 77 888 0000', 'address' => 'Pettah, Colombo', 'tax_id' => 'VAT-DEMO-001', 'bank_name' => 'Demo Bank', 'bank_account_holder' => 'Larevion Demo Supplies', 'bank_account_number' => '000987654321', 'bank_routing_code' => 'DEMO0001', 'commission_rate' => 10, 'status' => 'active']);
        $category = $this->upsert('product_categories', ['vendor_id' => $vendor, 'slug' => 'school-books'], ['name' => 'School books', 'description' => 'Textbooks and revision guides', 'status' => 'active']);
        $product = $this->upsert('vendor_products', ['vendor_id' => $vendor, 'sku' => 'BOOK-MATH-10'], ['category_id' => $category, 'name' => 'Mathematics textbook - Grade 10', 'category' => 'Books', 'description' => 'Approved mathematics textbook.', 'price' => 4500, 'cost' => 3000, 'stock_quantity' => 50, 'low_stock_threshold' => 5, 'status' => 'active', 'approval_status' => 'approved', 'approved_by' => $context['users']['school_admin']->id, 'approved_at' => now()->subDays(10), 'published_at' => now()->subDays(10), 'is_school_eligible' => true]);
        $variant = $this->upsert('product_variants', ['vendor_product_id' => $product, 'sku' => 'BOOK-MATH-10-STD'], ['name' => 'Standard edition', 'attributes' => $this->json(['edition' => '2026']), 'price' => 4500, 'cost' => 3000, 'is_active' => true]);
        $this->upsert('product_images', ['vendor_product_id' => $product, 'file_path' => 'demo/marketplace/math-textbook.jpg'], ['product_variant_id' => $variant, 'alt_text' => 'Mathematics textbook', 'sort_order' => 1, 'is_primary' => true]);
        $inventory = $this->upsert('inventories', ['vendor_product_id' => $product, 'product_variant_id' => $variant, 'warehouse_code' => 'COLOMBO-01'], ['vendor_id' => $vendor, 'quantity_on_hand' => 50, 'quantity_reserved' => 1, 'reorder_level' => 5]);
        $this->upsert('vendor_documents', ['vendor_id' => $vendor, 'document_type' => 'business_registration'], ['document_number' => 'BR-DEMO-001', 'file_path' => 'demo/vendors/business-registration.pdf', 'original_name' => 'business-registration.pdf', 'mime_type' => 'application/pdf', 'file_size' => 120000, 'status' => 'approved', 'reviewed_by' => $context['users']['school_admin']->id, 'reviewed_at' => now()->subDays(15)]);
        $this->upsert('vendor_school_assignments', ['vendor_id' => $vendor, 'school_id' => $context['school']], ['status' => 'approved', 'approved_by' => $context['users']['school_admin']->id, 'approved_at' => now()->subDays(12)]);
        $this->upsert('vendor_product_school_mappings', ['vendor_product_id' => $product, 'school_id' => $context['school'], 'branch_id' => $context['branch']], ['vendor_id' => $vendor, 'class_eligibility' => $this->json(['10']), 'price' => 4500, 'status' => 'active']);
        $this->upsert('offers', ['vendor_id' => $vendor, 'code' => 'WELCOME10'], ['vendor_product_id' => $product, 'product_category_id' => $category, 'name' => 'Welcome discount', 'discount_type' => 'percentage', 'discount_rate' => 10, 'max_uses' => 100, 'uses_count' => 3, 'starts_at' => now()->subDays(10), 'ends_at' => now()->addDays(30), 'status' => 'active']);
        $cart = $this->upsert('carts', ['school_id' => $context['school'], 'buyer_user_id' => $context['users']['parent']->id, 'status' => 'active'], ['tenant_id' => $context['tenant'], 'currency' => 'LKR', 'expires_at' => now()->addDays(3)]);
        $this->upsert('cart_items', ['cart_id' => $cart, 'vendor_product_id' => $product, 'product_variant_id' => $variant], ['vendor_id' => $vendor, 'quantity' => 1, 'unit_price_minor' => 450000, 'metadata' => $this->json(['demo' => true])]);
        $order = $this->upsert('orders', ['order_number' => 'ORD-2026-0001'], ['tenant_id' => $context['tenant'], 'school_id' => $context['school'], 'buyer_user_id' => $context['users']['parent']->id, 'status' => 'processing', 'payment_status' => 'paid', 'currency' => 'LKR', 'subtotal_minor' => 450000, 'discount_minor' => 0, 'shipping_minor' => 0, 'total_minor' => 450000, 'delivery_address' => '18 Lake View Road, Colombo', 'payment_method' => 'school_invoice', 'payment_reference' => 'DEMO-ORDER-PAY-001', 'idempotency_key' => 'demo-order-2026-0001']);
        $vendorOrder = $this->upsert('vendor_orders', ['order_id' => $order, 'vendor_id' => $vendor], ['sub_order_number' => 'VORD-2026-0001', 'status' => 'fulfilled', 'subtotal_minor' => 450000, 'commission_minor' => 45000, 'vendor_total_minor' => 405000, 'fulfilled_at' => now()->subDay()]);
        $item = $this->upsert('order_items', ['vendor_order_id' => $vendorOrder, 'vendor_product_id' => $product, 'product_variant_id' => $variant], ['vendor_id' => $vendor, 'quantity' => 1, 'unit_price_minor' => 450000, 'total_minor' => 450000, 'status' => 'fulfilled']);
        $this->upsert('shipments', ['vendor_order_id' => $vendorOrder, 'tracking_number' => 'DEMO-TRACK-001'], ['carrier' => 'Larevion Express', 'status' => 'delivered', 'shipped_at' => now()->subDays(2), 'delivered_at' => now()->subDay(), 'metadata' => $this->json(['demo' => true])]);
        $this->upsert('stock_reservations', ['reservation_key' => 'demo-order-2026-0001', 'inventory_id' => $inventory], ['cart_id' => $cart, 'order_id' => $order, 'quantity' => 1, 'status' => 'released', 'expires_at' => now()->subDay()]);
        $commission = $this->upsert('commissions', ['order_item_id' => $item], ['order_id' => $order, 'vendor_order_id' => $vendorOrder, 'vendor_id' => $vendor, 'rate' => 10, 'gross_minor' => 450000, 'commission_minor' => 45000, 'vendor_net_minor' => 405000, 'status' => 'approved']);
        $settlement = $this->upsert('vendor_settlements', ['vendor_id' => $vendor, 'settlement_number' => 'SET-2026-0001'], ['period_starts_on' => '2026-12-01', 'period_ends_on' => '2026-12-10', 'gross_minor' => 450000, 'commission_minor' => 45000, 'net_minor' => 405000, 'status' => 'paid', 'paid_at' => now()->subDay(), 'paid_by' => $context['users']['school_admin']->id]);
        $this->upsert('settlement_items', ['vendor_settlement_id' => $settlement, 'commission_id' => $commission], ['amount_minor' => 405000]);
        $this->upsert('order_returns', ['order_id' => $order, 'order_item_id' => $item], ['vendor_order_id' => $vendorOrder, 'requested_by' => $context['users']['parent']->id, 'quantity' => 1, 'reason' => 'Demo return request', 'status' => 'approved', 'reviewed_by' => $context['users']['school_admin']->id, 'reviewed_at' => now()->subHours(5)]);
        $this->upsert('inventory_adjustments', ['vendor_id' => $vendor, 'vendor_product_id' => $product, 'reason' => 'Order fulfillment'], ['user_id' => $vendorUser->id, 'quantity_change' => -1, 'quantity_before' => 51, 'quantity_after' => 50]);
        $legacyOrder = $this->upsert('marketplace_orders', ['order_number' => 'LEGACY-ORDER-2026-0001'], ['school_id' => $context['school'], 'buyer_user_id' => $context['users']['parent']->id, 'status' => 'fulfilled', 'subtotal' => 4500, 'total' => 4500, 'delivery_address' => '18 Lake View Road, Colombo', 'payment_method' => 'invoice']);
        $this->upsert('vendor_order_items', ['marketplace_order_id' => $legacyOrder, 'vendor_id' => $vendor, 'vendor_product_id' => $product], ['quantity' => 1, 'unit_price' => 4500, 'commission_amount' => 450, 'vendor_amount' => 4050, 'status' => 'fulfilled', 'fulfilled_at' => now()->subDay()]);
        $this->upsert('commission_rules', ['name' => 'Standard marketplace commission'], ['rate' => 10, 'priority' => 100, 'status' => 'active', 'starts_at' => now()->subMonth()]);
    }

    /** @param array<string, mixed> $context */
    private function operations(array $context): void
    {
        $documentType = $this->upsert('document_types', ['code' => 'BIRTH_CERTIFICATE'], ['name' => 'Birth certificate', 'allowed_mimes' => $this->json(['application/pdf', 'image/jpeg', 'image/png']), 'max_size_kb' => 10240, 'requires_expiry' => false, 'is_restricted' => true, 'is_active' => true]);
        $document = $this->upsert('documents', ['school_id' => $context['school'], 'title' => 'Aarav Perera birth certificate'], ['tenant_id' => $context['tenant'], 'branch_id' => $context['branch'], 'student_id' => $context['students']['STU-001'], 'document_type_id' => $documentType, 'uploaded_by' => $context['users']['school_admin']->id, 'type' => 'birth_certificate', 'original_name' => 'aarav-birth-certificate.pdf', 'mime_type' => 'application/pdf', 'size' => 128000, 'checksum' => hash('sha256', 'demo-birth-certificate'), 'disk' => 'local', 'path' => 'demo/documents/aarav-birth-certificate.pdf', 'status' => 'verified', 'current_version' => 1, 'verified_by' => $context['users']['school_admin']->id, 'verified_at' => now()->subDays(4)]);
        $this->upsert('document_versions', ['document_id' => $document, 'version' => 1], ['uploaded_by' => $context['users']['school_admin']->id, 'original_name' => 'aarav-birth-certificate.pdf', 'mime_type' => 'application/pdf', 'size' => 128000, 'checksum' => hash('sha256', 'demo-birth-certificate'), 'disk' => 'local', 'path' => 'demo/documents/aarav-birth-certificate.pdf']);
        $template = $this->upsert('document_templates', ['school_id' => $context['school'], 'code' => 'STUDENT-REPORT'], ['tenant_id' => $context['tenant'], 'created_by' => $context['users']['school_admin']->id, 'updated_by' => $context['users']['school_admin']->id, 'name' => 'Student report template', 'type' => 'report_card', 'status' => 'active', 'content' => $this->json(['title' => 'Student report card']), 'version' => 1]);
        $this->upsert('school_documents', ['school_id' => $context['school'], 'document_type' => 'registration_certificate'], ['reviewed_by' => $context['users']['super_admin']->id, 'disk' => 'local', 'path' => 'demo/schools/registration-certificate.pdf', 'original_name' => 'registration-certificate.pdf', 'mime_type' => 'application/pdf', 'size' => 150000, 'status' => 'approved', 'review_note' => 'Demo school document approved.', 'reviewed_at' => now()->subDays(15)]);
        $this->upsert('certificate_sequences', ['school_id' => $context['school'], 'certificate_type' => 'transfer', 'sequence_year' => 2026], ['next_number' => 1001]);
        $this->upsert('certificates', ['school_id' => $context['school'], 'certificate_number' => 'CERT-2026-0001'], ['tenant_id' => $context['tenant'], 'student_id' => $context['students']['STU-001'], 'document_template_id' => $template, 'generated_by' => $context['users']['school_admin']->id, 'certificate_type' => 'enrollment', 'idempotency_key' => 'demo-certificate-001', 'verification_hash' => hash('sha256', 'demo-certificate'), 'payload' => $this->json(['student' => 'Aarav Perera']), 'status' => 'issued', 'disk' => 'local', 'path' => 'demo/certificates/enrollment-0001.pdf', 'issued_on' => '2026-12-01', 'generated_at' => now()->subDays(10)]);
        $this->upsertCreatedOnly('file_access_logs', ['tenant_id' => $context['tenant'], 'document_id' => $document, 'actor_id' => $context['users']['school_admin']->id, 'action' => 'view'], ['school_id' => $context['school'], 'ip_address' => '127.0.0.1', 'user_agent' => 'Demo browser']);
        $this->upsert('support_tickets', ['tenant_id' => $context['tenant'], 'subject' => 'Demo parent portal question'], ['school_id' => $context['school'], 'requester_id' => $context['users']['parent']->id, 'assignee_id' => $context['users']['school_admin']->id, 'description' => 'Parent asked how to download the latest report card.', 'category' => 'portal', 'priority' => 'normal', 'status' => 'open', 'metadata' => $this->json(['demo' => true]), 'last_reply_at' => now()->subHours(2)]);
        $this->upsert('audit_logs', ['school_id' => $context['school'], 'action' => 'demo.seeded', 'entity_type' => School::class, 'entity_id' => $context['school']], ['user_id' => $context['users']['school_admin']->id, 'metadata' => $this->json(['message' => 'Demo workspace data created']), 'ip_address' => '127.0.0.1']);
        $this->upsert('platform_transactions', ['tenant_id' => $context['tenant'], 'reference' => 'PLATFORM-DEMO-001'], ['type' => 'subscription_payment', 'amount' => 0, 'currency' => 'LKR', 'status' => 'succeeded', 'provider' => 'manual', 'metadata' => $this->json(['demo' => true]), 'recorded_by' => $context['users']['super_admin']->id, 'occurred_at' => now()->subDays(19)]);
    }

    private function upsert(string $table, array $unique, array $values): int
    {
        $query = DB::table($table);
        foreach ($unique as $column => $value) {
            $value === null ? $query->whereNull($column) : $query->where($column, $value);
        }
        $existing = $query->first();
        if ($existing) {
            DB::table($table)->where('id', $existing->id)->update([...$values, 'updated_at' => now()]);

            return (int) $existing->id;
        }

        return (int) DB::table($table)->insertGetId([...$unique, ...$values, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function upsertCreatedOnly(string $table, array $unique, array $values): int
    {
        $query = DB::table($table);
        foreach ($unique as $column => $value) {
            $value === null ? $query->whereNull($column) : $query->where($column, $value);
        }
        $existing = $query->first();
        if ($existing) {
            if ($values !== []) {
                DB::table($table)->where('id', $existing->id)->update($values);
            }

            return (int) $existing->id;
        }

        return (int) DB::table($table)->insertGetId([...$unique, ...$values, 'created_at' => now()]);
    }

    private function json(mixed $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR);
    }
}
