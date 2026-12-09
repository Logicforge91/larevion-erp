<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('student_transfers')) {
            Schema::table('student_transfers', function (Blueprint $table): void {
                if (! Schema::hasColumn('student_transfers', 'target_student_id')) {
                    $table->foreignId('target_student_id')->nullable()->after('student_id')->constrained('students')->nullOnDelete();
                }
                if (! Schema::hasColumn('student_transfers', 'to_academic_year_id')) {
                    $table->foreignId('to_academic_year_id')->nullable()->after('to_school_id')->constrained('academic_years')->nullOnDelete();
                }
                if (! Schema::hasColumn('student_transfers', 'to_class_name')) {
                    $table->string('to_class_name', 80)->nullable()->after('to_academic_year_id');
                }
                if (! Schema::hasColumn('student_transfers', 'to_section')) {
                    $table->string('to_section', 30)->nullable()->after('to_class_name');
                }
            });
        }
        if (Schema::hasTable('student_enrollments') && ! Schema::hasIndex('student_enrollments', 'stu_enrollments_scope_status_index')) {
            Schema::table('student_enrollments', function (Blueprint $table): void {
                $table->index(['school_id', 'academic_year_id', 'class_name', 'section', 'status'], 'stu_enrollments_scope_status_index');
            });
        }

        foreach (['students.medical.view' => 'medical.view', 'students.medical.manage' => 'medical.manage'] as $name => $action) {
            $permissionId = DB::table('permissions')->where('name', $name)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'name' => $name,
                    'module' => 'students',
                    'action' => $action,
                    'description' => 'Access confidential student medical information.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $roleIds = DB::table('roles')->whereNull('tenant_id')->whereIn('slug', ['super_admin', 'school_admin', 'principal'])->pluck('id');
            foreach ($roleIds as $roleId) {
                DB::table('role_permissions')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (['students.medical.view', 'students.medical.manage'] as $name) {
            $permissionId = DB::table('permissions')->where('name', $name)->value('id');
            if ($permissionId) {
                DB::table('role_permissions')->where('permission_id', $permissionId)->delete();
                DB::table('permissions')->where('id', $permissionId)->delete();
            }
        }
        if (Schema::hasTable('student_enrollments') && Schema::hasIndex('student_enrollments', 'stu_enrollments_scope_status_index')) {
            Schema::table('student_enrollments', function (Blueprint $table): void {
                // The composite index is also the only usable index for the school and academic-year foreign keys.
                if (! Schema::hasIndex('student_enrollments', 'student_enrollments_school_id_index')) {
                    $table->index('school_id', 'student_enrollments_school_id_index');
                }
                if (! Schema::hasIndex('student_enrollments', 'student_enrollments_academic_year_id_index')) {
                    $table->index('academic_year_id', 'student_enrollments_academic_year_id_index');
                }
                $table->dropIndex('stu_enrollments_scope_status_index');
            });
        }
        if (Schema::hasTable('student_transfers')) {
            Schema::table('student_transfers', function (Blueprint $table): void {
                if (Schema::hasColumn('student_transfers', 'target_student_id')) {
                    $table->dropConstrainedForeignId('target_student_id');
                }
                if (Schema::hasColumn('student_transfers', 'to_academic_year_id')) {
                    $table->dropConstrainedForeignId('to_academic_year_id');
                }
                $columns = array_values(array_filter(['to_class_name', 'to_section'], fn (string $column): bool => Schema::hasColumn('student_transfers', $column)));
                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
