<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roles = [
            'school_owner' => [
                'name' => 'School Owner',
                'description' => 'Institution governance and branch management',
            ],
            'librarian' => [
                'name' => 'Librarian',
                'description' => 'Library catalogue, issuing and returns',
            ],
            'transport_manager' => [
                'name' => 'Transport Manager',
                'description' => 'Routes, drivers and student transport',
            ],
        ];

        foreach ($roles as $slug => $role) {
            if (! DB::table('roles')->whereNull('tenant_id')->where('slug', $slug)->exists()) {
                DB::table('roles')->insert([
                    'name' => $role['name'],
                    'slug' => $slug,
                    'is_system' => true,
                    'description' => $role['description'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $rolePermissions = [
            'school_owner' => [
                'dashboard.view',
                'settings.view',
                'settings.update',
                'tenant.settings.view',
                'tenant.settings.update',
                'reports.view',
            ],
            'librarian' => [
                'dashboard.view',
                'library.view',
                'library.create',
                'library.update',
                'library.delete',
            ],
            'transport_manager' => [
                'dashboard.view',
                'transport.view',
                'transport.create',
                'transport.update',
                'transport.delete',
            ],
            'principal' => ['hr.view'],
        ];

        $permissionIds = DB::table('permissions')
            ->whereIn('name', collect($rolePermissions)->flatten()->unique()->all())
            ->pluck('id', 'name');
        $globalRoleIds = DB::table('roles')
            ->whereNull('tenant_id')
            ->whereIn('slug', array_keys($rolePermissions))
            ->pluck('id', 'slug');

        foreach ($rolePermissions as $roleSlug => $permissionNames) {
            $roleId = $globalRoleIds[$roleSlug] ?? null;
            if (! $roleId) {
                continue;
            }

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

        $tenantIds = DB::table('tenants')->pluck('id');
        foreach ($tenantIds as $tenantId) {
            foreach ($globalRoleIds as $roleSlug => $globalRoleId) {
                $globalRole = DB::table('roles')->where('id', $globalRoleId)->first();
                $tenantRoleId = DB::table('roles')
                    ->where('tenant_id', $tenantId)
                    ->where('slug', $roleSlug)
                    ->value('id');

                if (! $tenantRoleId) {
                    $tenantRoleId = DB::table('roles')->insertGetId([
                        'tenant_id' => $tenantId,
                        'name' => $globalRole->name,
                        'slug' => $globalRole->slug,
                        'is_system' => true,
                        'description' => $globalRole->description,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                foreach ($rolePermissions[$roleSlug] ?? [] as $permissionName) {
                    $permissionId = $permissionIds[$permissionName] ?? null;
                    if (! $permissionId) {
                        continue;
                    }

                    DB::table('role_permissions')->insertOrIgnore([
                        'role_id' => $tenantRoleId,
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
        $roleSlugs = ['school_owner', 'librarian', 'transport_manager'];
        $roleIds = DB::table('roles')->whereIn('slug', $roleSlugs)->pluck('id');
        DB::table('role_scopes')->whereIn('role_id', $roleIds)->delete();
        DB::table('role_permissions')->whereIn('role_id', $roleIds)->delete();
        DB::table('roles')->whereIn('id', $roleIds)->delete();
    }
};
