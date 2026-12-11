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
        $permissions = [
            'dashboard.view' => 'View the school dashboard.',
            'front-office.view' => 'View front-office operations.',
            'admissions.view' => 'View admissions operations.',
            'students.view' => 'View student records.',
            'academics.view' => 'View academic operations.',
            'attendance.view' => 'View attendance operations.',
            'timetable.view' => 'View timetable operations.',
            'examinations.view' => 'View examination operations.',
            'finance.view' => 'View finance operations.',
            'hr.view' => 'View human resources operations.',
            'library.view' => 'View library operations.',
            'transport.view' => 'View transport operations.',
            'hostel.view' => 'View hostel operations.',
            'inventory.view' => 'View inventory operations.',
            'lms.view' => 'View learning management operations.',
            'communication.view' => 'View communication operations.',
            'health.view' => 'View health records.',
            'events.view' => 'View school events.',
            'certificates.view' => 'View certificates.',
            'id-cards.view' => 'View ID cards.',
            'documents.view' => 'View school documents.',
            'documents.upload' => 'Upload school documents.',
            'documents.verify' => 'Verify school documents.',
            'documents.manage_templates' => 'Manage document templates.',
            'documents.export' => 'Export school documents.',
            'certificates.generate' => 'Generate certificates.',
            'payroll.view' => 'View payroll operations.',
            'marketplace.view' => 'View marketplace operations.',
            'reports.view' => 'View school reports.',
            'help-desk.view' => 'View help-desk operations.',
            'settings.view' => 'View school settings.',
        ];

        foreach ($permissions as $name => $description) {
            [$module, $action] = explode('.', $name, 2);
            DB::table('permissions')->insertOrIgnore([
                'name' => $name,
                'module' => $module,
                'action' => $action,
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $rolePermissions = [
            'super_admin' => array_keys($permissions),
            'school_admin' => array_keys($permissions),
            'principal' => array_values(array_diff(array_keys($permissions), ['hr.view', 'payroll.view', 'settings.view', 'marketplace.view'])),
            'teacher' => ['dashboard.view', 'students.view', 'academics.view', 'attendance.view', 'timetable.view', 'examinations.view', 'lms.view', 'communication.view', 'library.view', 'events.view', 'reports.view'],
            'accountant' => ['dashboard.view', 'finance.view', 'reports.view', 'communication.view', 'settings.view', 'documents.view', 'documents.upload', 'documents.export', 'certificates.view', 'certificates.generate'],
            'hr' => ['dashboard.view', 'hr.view', 'payroll.view', 'reports.view', 'communication.view', 'settings.view', 'documents.view', 'documents.upload', 'documents.verify', 'documents.export', 'certificates.view', 'certificates.generate'],
        ];

        $permissionIds = DB::table('permissions')->whereIn('name', array_keys($permissions))->pluck('id', 'name');
        foreach ($rolePermissions as $roleSlug => $permissionNames) {
            $roleIds = DB::table('roles')->where('slug', $roleSlug)->pluck('id');
            foreach ($roleIds as $roleId) {
                foreach ($permissionNames as $permissionName) {
                    $permissionId = $permissionIds[$permissionName] ?? null;
                    if (! $permissionId) {
                        continue;
                    }

                    DB::table('role_permissions')->insertOrIgnore([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Permission rows may be assigned to tenant roles after this migration runs.
        // Preserve those assignments rather than deleting shared authorization data.
    }
};
