<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('permissions')->insertOrIgnore([
            [
                'name' => 'payroll.view',
                'module' => 'payroll',
                'action' => 'view',
                'description' => 'View payroll operations.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'school_owner.payroll.view',
                'module' => 'school_owner',
                'action' => 'payroll.view',
                'description' => 'View payroll.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $permissionIds = DB::table('permissions')
            ->whereIn('name', ['payroll.view', 'school_owner.payroll.view'])
            ->pluck('id');

        foreach (DB::table('roles')->where('slug', 'school_owner')->pluck('id') as $roleId) {
            foreach ($permissionIds as $permissionId) {
                DB::table('role_permissions')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Keep these shared grants because existing workspaces may rely on them.
    }
};
