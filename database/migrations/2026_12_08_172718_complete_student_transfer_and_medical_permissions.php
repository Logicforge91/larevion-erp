<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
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
    }
};
