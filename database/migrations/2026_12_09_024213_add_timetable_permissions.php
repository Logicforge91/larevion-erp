<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        foreach (['timetable.view', 'timetable.create', 'timetable.update', 'timetable.publish'] as $name) {
            [$module, $action] = explode('.', $name, 2);
            $permissionId = DB::table('permissions')->where('name', $name)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId(['name' => $name, 'module' => $module, 'action' => $action, 'created_at' => $now, 'updated_at' => $now]);
            }
            foreach (DB::table('roles')->whereNull('tenant_id')->whereIn('slug', ['super_admin', 'school_admin', 'principal'])->pluck('id') as $roleId) {
                DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId, 'created_at' => $now, 'updated_at' => $now]);
            }
            if ($name === 'timetable.view') {
                foreach (DB::table('roles')->whereNull('tenant_id')->where('slug', 'teacher')->pluck('id') as $roleId) {
                    DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId, 'created_at' => $now, 'updated_at' => $now]);
                }
            }
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->whereIn('name', ['timetable.view', 'timetable.create', 'timetable.update', 'timetable.publish'])->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('user_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
