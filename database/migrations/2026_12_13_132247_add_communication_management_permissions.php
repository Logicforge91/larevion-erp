<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            'communication.create' => 'Create communication records.',
            'communication.update' => 'Update communication records.',
            'communication.delete' => 'Delete communication records.',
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
        $roleIds = DB::table('roles')->whereIn('slug', ['school_admin', 'principal', 'hr'])->pluck('id');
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
        $permissionIds = DB::table('permissions')->whereIn('name', ['communication.create', 'communication.update', 'communication.delete'])->pluck('id');
        $roleIds = DB::table('roles')->whereIn('slug', ['school_admin', 'principal', 'hr'])->pluck('id');
        DB::table('role_permissions')->whereIn('role_id', $roleIds)->whereIn('permission_id', $permissionIds)->delete();
    }
};
