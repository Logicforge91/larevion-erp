<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $globalRoles = DB::table('roles')
            ->whereNull('tenant_id')
            ->whereIn('slug', ['school_admin', 'principal', 'teacher', 'accountant', 'hr', 'student', 'parent'])
            ->get();

        DB::table('tenants')->orderBy('id')->each(function (object $tenant) use ($globalRoles): void {
            $school = DB::table('schools')
                ->where('tenant_id', $tenant->id)
                ->orderBy('id')
                ->first();
            if (! $school) {
                return;
            }

            $now = now();
            DB::table('school_settings')->upsert([
                ['school_id' => $school->id, 'key' => 'profile.name', 'value' => json_encode($school->name), 'is_sensitive' => false, 'created_at' => $now, 'updated_at' => $now],
                ['school_id' => $school->id, 'key' => 'general.timezone', 'value' => json_encode($school->timezone), 'is_sensitive' => false, 'created_at' => $now, 'updated_at' => $now],
                ['school_id' => $school->id, 'key' => 'general.currency', 'value' => json_encode($school->currency), 'is_sensitive' => false, 'created_at' => $now, 'updated_at' => $now],
            ], ['school_id', 'key'], ['value', 'updated_at']);
            DB::table('tenant_settings')->upsert([
                ['tenant_id' => $tenant->id, 'key' => 'branding.primary_color', 'value' => json_encode('#1d4ed8'), 'is_sensitive' => false, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenant->id, 'key' => 'branding.secondary_color', 'value' => json_encode('#0f172a'), 'is_sensitive' => false, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenant->id, 'key' => 'general.timezone', 'value' => json_encode($school->timezone), 'is_sensitive' => false, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenant->id, 'key' => 'general.currency', 'value' => json_encode($school->currency), 'is_sensitive' => false, 'created_at' => $now, 'updated_at' => $now],
            ], ['tenant_id', 'key'], ['value', 'updated_at']);

            $startYear = now()->month >= 4 ? now()->year : now()->year - 1;
            $yearName = $startYear.'-'.($startYear + 1);
            $academicYear = DB::table('academic_years')
                ->where('school_id', $school->id)
                ->where('name', $yearName)
                ->first();
            if (! $academicYear) {
                $academicYearId = DB::table('academic_years')->insertGetId([
                    'school_id' => $school->id,
                    'name' => $yearName,
                    'starts_on' => $startYear.'-04-01',
                    'ends_on' => ($startYear + 1).'-03-31',
                    'is_current' => true,
                    'status' => 'open',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $academicYearId = $academicYear->id;
            }

            DB::table('branches')->insertOrIgnore([
                'school_id' => $school->id,
                'name' => 'Main Campus',
                'code' => 'MAIN',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            foreach ([
                ['name' => 'Term 1', 'starts_on' => $startYear.'-04-01', 'ends_on' => $startYear.'-07-31'],
                ['name' => 'Term 2', 'starts_on' => $startYear.'-08-01', 'ends_on' => $startYear.'-11-30'],
                ['name' => 'Term 3', 'starts_on' => $startYear.'-12-01', 'ends_on' => ($startYear + 1).'-03-31'],
            ] as $term) {
                DB::table('academic_terms')->insertOrIgnore([
                    'school_id' => $school->id,
                    'academic_year_id' => $academicYearId,
                    'name' => $term['name'],
                    'starts_on' => $term['starts_on'],
                    'ends_on' => $term['ends_on'],
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach (['admissions', 'students', 'attendance', 'finance', 'marketplace'] as $feature) {
                DB::table('tenant_features')->insertOrIgnore([
                    'tenant_id' => $tenant->id,
                    'feature' => $feature,
                    'enabled' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach ($globalRoles as $globalRole) {
                $tenantRoleId = DB::table('roles')
                    ->where('tenant_id', $tenant->id)
                    ->where('slug', $globalRole->slug)
                    ->value('id');
                if (! $tenantRoleId) {
                    $tenantRoleId = DB::table('roles')->insertGetId([
                        'tenant_id' => $tenant->id,
                        'name' => $globalRole->name,
                        'slug' => $globalRole->slug,
                        'is_system' => true,
                        'description' => $globalRole->description,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                foreach (DB::table('role_permissions')->where('role_id', $globalRole->id)->pluck('permission_id') as $permissionId) {
                    DB::table('role_permissions')->insertOrIgnore([
                        'role_id' => $tenantRoleId,
                        'permission_id' => $permissionId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Existing tenant data is intentionally preserved on rollback.
    }
};
