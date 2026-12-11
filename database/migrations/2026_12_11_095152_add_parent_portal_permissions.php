<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $permissionId = DB::table('permissions')->where('name', 'attendance.view')->value('id');
        if (! $permissionId) {
            return;
        }

        $parentRoleIds = DB::table('roles')->where('slug', 'parent')->pluck('id');
        foreach ($parentRoleIds as $roleId) {
            DB::table('role_permissions')->insertOrIgnore([
                'role_id' => $roleId,
                'permission_id' => $permissionId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('name', 'attendance.view')->value('id');
        if (! $permissionId) {
            return;
        }

        $parentRoleIds = DB::table('roles')->where('slug', 'parent')->pluck('id');
        DB::table('role_permissions')
            ->whereIn('role_id', $parentRoleIds)
            ->where('permission_id', $permissionId)
            ->delete();
    }
};
