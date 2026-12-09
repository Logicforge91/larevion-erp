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
        foreach (['schools.view', 'schools.create', 'schools.update', 'schools.approve', 'schools.reject', 'schools.documents.verify', 'schools.branding.update', 'branches.view', 'branches.create', 'branches.update', 'platform.dashboard.view'] as $permission) {
            [$module, $action] = explode('.', $permission, 2);
            DB::table('permissions')->insertOrIgnore(['name' => $permission, 'module' => $module, 'action' => $action, 'created_at' => now(), 'updated_at' => now()]);
        }
        $schoolAdminRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'school_admin')->value('id');
        $principalRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'principal')->value('id');
        $platformAdminRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'super_admin')->value('id');
        $permissionIds = DB::table('permissions')->whereIn('name', ['schools.view', 'schools.update', 'schools.branding.update', 'branches.view', 'branches.create', 'branches.update'])->pluck('id');
        foreach ([$schoolAdminRoleId, $principalRoleId] as $roleId) {
            foreach ($permissionIds as $permissionId) {
                DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        $platformPermissionIds = DB::table('permissions')->whereIn('name', ['schools.view', 'schools.create', 'schools.update', 'schools.approve', 'schools.reject', 'schools.documents.verify', 'platform.dashboard.view'])->pluck('id');
        foreach ($platformPermissionIds as $permissionId) {
            DB::table('role_permissions')->insertOrIgnore(['role_id' => $platformAdminRoleId, 'permission_id' => $permissionId, 'created_at' => now(), 'updated_at' => now()]);
        }
        //
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('permissions')->whereIn('name', ['schools.view', 'schools.create', 'schools.update', 'schools.approve', 'schools.reject', 'schools.documents.verify', 'schools.branding.update', 'branches.view', 'branches.create', 'branches.update', 'platform.dashboard.view'])->delete();
        //
    }
};
