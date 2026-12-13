<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            'health.create' => 'Create health records.',
            'health.update' => 'Update health records.',
            'health.delete' => 'Delete health records.',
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

        $permissionIds = DB::table('permissions')->whereIn('name', array_keys($permissions))->pluck('id');
        $roleIds = DB::table('roles')->whereIn('slug', ['school_admin', 'principal'])->pluck('id');
        foreach ($roleIds as $roleId) {
            foreach ($permissionIds as $permissionId) {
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
        $permissionIds = DB::table('permissions')->whereIn('name', ['health.create', 'health.update', 'health.delete'])->pluck('id');
        $roleIds = DB::table('roles')->whereIn('slug', ['school_admin', 'principal'])->pluck('id');
        DB::table('role_permissions')->whereIn('role_id', $roleIds)->whereIn('permission_id', $permissionIds)->delete();
    }
};
