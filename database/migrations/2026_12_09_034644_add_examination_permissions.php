<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissionNames = [
            'examinations.view',
            'examinations.create',
            'examinations.update',
            'examinations.verify',
            'examinations.approve',
            'examinations.publish',
            'examinations.revaluation',
        ];

        foreach ($permissionNames as $permissionName) {
            [$module, $action] = explode('.', $permissionName, 2);
            DB::table('permissions')->updateOrInsert(
                ['name' => $permissionName],
                ['module' => $module, 'action' => $action, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        $permissionIds = DB::table('permissions')->whereIn('name', $permissionNames)->pluck('id', 'name');
        $rolePermissions = [
            'super_admin' => $permissionNames,
            'school_admin' => $permissionNames,
            'principal' => $permissionNames,
            'teacher' => ['examinations.view', 'examinations.create', 'examinations.update'],
            'student' => ['examinations.view'],
            'parent' => ['examinations.view'],
        ];

        foreach ($rolePermissions as $roleSlug => $permissions) {
            $roleId = DB::table('roles')->where('slug', $roleSlug)->where('is_system', true)->value('id');
            if (! $roleId) {
                continue;
            }

            foreach ($permissions as $permissionName) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permissionIds[$permissionName]],
                    ['created_at' => now(), 'updated_at' => now()],
                );
            }
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->where('module', 'examinations')->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
