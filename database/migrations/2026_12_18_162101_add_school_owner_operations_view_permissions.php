<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $permissions = [
            [
                'name' => 'reports.view',
                'module' => 'reports',
                'action' => 'view',
                'description' => 'View school reports.',
            ],
            [
                'name' => 'inventory.view',
                'module' => 'inventory',
                'action' => 'view',
                'description' => 'View inventory operations.',
            ],
            [
                'name' => 'settings.view',
                'module' => 'settings',
                'action' => 'view',
                'description' => 'View school settings.',
            ],
            [
                'name' => 'settings.update',
                'module' => 'settings',
                'action' => 'update',
                'description' => 'Update school settings.',
            ],
            [
                'name' => 'school_owner.reports.view',
                'module' => 'school_owner',
                'action' => 'reports.view',
                'description' => 'View operating reports.',
            ],
            [
                'name' => 'school_owner.inventory.view',
                'module' => 'school_owner',
                'action' => 'inventory.view',
                'description' => 'View inventory.',
            ],
            [
                'name' => 'school_owner.settings.view',
                'module' => 'school_owner',
                'action' => 'settings.view',
                'description' => 'View branding and settings.',
            ],
            [
                'name' => 'school_owner.settings.manage',
                'module' => 'school_owner',
                'action' => 'settings.manage',
                'description' => 'Manage branding and settings.',
            ],
        ];

        DB::table('permissions')->insertOrIgnore(
            collect($permissions)->map(fn (array $permission): array => [
                ...$permission,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all(),
        );

        $permissionIds = DB::table('permissions')
            ->whereIn('name', collect($permissions)->pluck('name')->all())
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
