<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $modules = [
            'front-office', 'hr', 'payroll', 'library', 'transport', 'hostel', 'inventory', 'lms',
            'communication', 'health', 'events', 'certificates', 'id-cards', 'help-desk',
        ];
        $permissions = collect($modules)->flatMap(fn (string $module): array => array_map(
            fn (string $action): string => $module.'.'.$action,
            ['create', 'update', 'delete'],
        ))->values()->all();

        foreach ($permissions as $permission) {
            [$module, $action] = explode('.', $permission, 2);
            DB::table('permissions')->insertOrIgnore([
                'name' => $permission,
                'module' => $module,
                'action' => $action,
                'description' => ucfirst(str_replace('-', ' ', $module)).' '.$action.' permission.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $permissionIds = DB::table('permissions')->whereIn('name', $permissions)->pluck('id');
        $roleIds = DB::table('roles')->whereIn('slug', ['super_admin', 'school_admin'])->pluck('id');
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
        $permissions = collect([
            'front-office', 'hr', 'payroll', 'library', 'transport', 'hostel', 'inventory', 'lms',
            'communication', 'health', 'events', 'certificates', 'id-cards', 'help-desk',
        ])->flatMap(fn (string $module): array => array_map(
            fn (string $action): string => $module.'.'.$action,
            ['create', 'update', 'delete'],
        ))->values()->all();
        $permissionIds = DB::table('permissions')->whereIn('name', $permissions)->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
