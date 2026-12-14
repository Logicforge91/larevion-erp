<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * View grants backing the sidebar menus for already-implemented modules.
     * school_admin already holds every *.view; these add read access for the
     * governance/operations roles whose workspaces now link to the modules.
     */
    public function up(): void
    {
        $rolePermissions = [
            'school_owner' => [
                'hr.view', 'payroll.view', 'library.view', 'transport.view',
                'hostel.view', 'inventory.view', 'front-office.view',
                'communication.view', 'health.view', 'events.view',
            ],
            'accountant' => ['payroll.view', 'inventory.view'],
            'hr' => ['events.view', 'front-office.view'],
            'librarian' => ['communication.view', 'reports.view'],
            'transport_manager' => ['communication.view', 'reports.view'],
        ];

        $permissionIds = DB::table('permissions')
            ->whereIn('name', collect($rolePermissions)->flatten()->unique()->all())
            ->pluck('id', 'name');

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

    public function down(): void
    {
        // Permission assignments may be relied on by tenant roles; keep them.
    }
};
