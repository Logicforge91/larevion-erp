<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Split the combined "Roles & permissions" navigation entries into two
 * distinct menu items — Roles and Permissions — in every navigation
 * surface that carried the combined entry:
 *
 *  - the super-admin platform menu (`platform_menu` portal, item keys were
 *    `roles-permissions`), and
 *  - the super-admin workspace nav (`nav` placement, no portal/item_key),
 *  - the school workspace nav: new Roles / Permissions entries pointing at
 *    the school Settings screens, assigned to every global role so that
 *    visibility is decided purely by the permission gate below.
 *
 * Each new item carries its own `permission_id` (Roles -> `roles.view`,
 * Permissions -> `permissions.view`), which MenuService evaluates for the
 * authenticated user on every request: a user whose assigned roles do not
 * grant the permission never sees the item, even when the item is assigned
 * to their role. The historical migrations are left untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('workspace_menu_items') || ! Schema::hasTable('role_menu_items')) {
            return;
        }

        $permissionsViewId = $this->ensurePermissionsViewPermission();
        $rolesViewId = DB::table('permissions')->where('name', 'roles.view')->value('id');

        $this->splitCombinedItems($rolesViewId, $permissionsViewId);
        $this->createSchoolSettingsItems($rolesViewId, $permissionsViewId);
    }

    public function down(): void
    {
        if (! Schema::hasTable('workspace_menu_items')) {
            return;
        }

        $newKeys = ['roles', 'permissions', 'school-roles', 'school-permissions'];
        DB::table('workspace_menu_items')->whereIn('item_key', $newKeys)->delete();

        $combined = [
            ['label' => 'Roles & permissions', 'icon' => 'shield', 'route' => 'super-admin.module', 'params' => json_encode(['module' => 'roles-permissions']), 'portal' => null, 'section' => null, 'item_key' => null, 'placement' => 'nav'],
            ['label' => 'Roles & permissions', 'icon' => 'settings', 'route' => 'super-admin.module', 'params' => json_encode(['module' => 'roles-permissions']), 'portal' => 'platform_menu', 'section' => 'Administration', 'item_key' => 'roles-permissions', 'placement' => 'platform_menu'],
        ];

        $superAdminRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'super_admin')->value('id');

        foreach ($combined as $item) {
            $exists = DB::table('workspace_menu_items')
                ->where('label', $item['label'])
                ->where('route', $item['route'])
                ->where('params', $item['params'])
                ->where('portal', $item['portal'])
                ->exists();
            if ($exists || ! $superAdminRoleId) {
                continue;
            }

            $itemId = DB::table('workspace_menu_items')->insertGetId([
                'label' => $item['label'],
                'icon' => $item['icon'],
                'route' => $item['route'],
                'params' => $item['params'],
                'portal' => $item['portal'],
                'section' => $item['section'],
                'item_key' => $item['item_key'],
                'permission_id' => null,
                'is_active' => true,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $position = (int) (DB::table('role_menu_items')->where('role_id', $superAdminRoleId)->where('placement', $item['placement'])->max('position') ?? -1) + 1;
            DB::table('role_menu_items')->insert([
                'role_id' => $superAdminRoleId,
                'menu_item_id' => $itemId,
                'placement' => $item['placement'],
                'position' => $position,
                'is_primary' => false,
            ]);
        }

        $permissionsViewId = DB::table('permissions')->where('name', 'permissions.view')->value('id');
        if ($permissionsViewId) {
            DB::table('role_permissions')->where('permission_id', $permissionsViewId)->delete();
            DB::table('user_permissions')->where('permission_id', $permissionsViewId)->delete();
            DB::table('permissions')->where('id', $permissionsViewId)->delete();
        }
    }

    private function ensurePermissionsViewPermission(): int
    {
        $existing = DB::table('permissions')->where('name', 'permissions.view')->value('id');
        if ($existing) {
            return (int) $existing;
        }

        $id = DB::table('permissions')->insertGetId([
            'name' => 'permissions.view',
            'module' => 'permissions',
            'action' => 'view',
            'description' => 'View the permission catalogue and endpoint permission mappings.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Everyone who could view the combined Roles & permissions area via
        // roles.view keeps equivalent access to the Permissions area.
        $rolesViewId = DB::table('permissions')->where('name', 'roles.view')->value('id');
        if ($rolesViewId) {
            $roleIds = DB::table('role_permissions')->where('permission_id', $rolesViewId)->pluck('role_id');
            foreach ($roleIds as $roleId) {
                DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $id]);
            }
        }

        return $id;
    }

    private function splitCombinedItems(?int $rolesViewId, int $permissionsViewId): void
    {
        $combinedItems = DB::table('workspace_menu_items')
            ->where('label', 'Roles & permissions')
            ->where('route', 'super-admin.module')
            ->get();

        foreach ($combinedItems as $combined) {
            $assignments = DB::table('role_menu_items')
                ->where('menu_item_id', $combined->id)
                ->get(['role_id', 'placement', 'position', 'is_primary']);

            $rolesItemId = DB::table('workspace_menu_items')->insertGetId([
                'label' => 'Roles',
                'icon' => 'users',
                'route' => 'super-admin.module',
                'params' => json_encode(['module' => 'roles']),
                'portal' => $combined->portal,
                'section' => $combined->section,
                'parent_label' => $combined->parent_label,
                'item_key' => 'roles',
                'permission_id' => $rolesViewId,
                'is_active' => true,
                'sort_order' => $combined->sort_order ?? 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $permissionsItemId = DB::table('workspace_menu_items')->insertGetId([
                'label' => 'Permissions',
                'icon' => 'shield',
                'route' => 'super-admin.module',
                'params' => json_encode(['module' => 'permissions']),
                'portal' => $combined->portal,
                'section' => $combined->section,
                'parent_label' => $combined->parent_label,
                'item_key' => 'permissions',
                'permission_id' => $permissionsViewId,
                'is_active' => true,
                'sort_order' => $combined->sort_order ?? 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($assignments as $assignment) {
                // Make room for the second item directly after the combined one.
                DB::table('role_menu_items')
                    ->where('role_id', $assignment->role_id)
                    ->where('placement', $assignment->placement)
                    ->where('position', '>', $assignment->position)
                    ->increment('position');

                DB::table('role_menu_items')->insert([
                    'role_id' => $assignment->role_id,
                    'menu_item_id' => $rolesItemId,
                    'placement' => $assignment->placement,
                    'position' => $assignment->position,
                    'is_primary' => $assignment->is_primary,
                ]);
                DB::table('role_menu_items')->insert([
                    'role_id' => $assignment->role_id,
                    'menu_item_id' => $permissionsItemId,
                    'placement' => $assignment->placement,
                    'position' => $assignment->position + 1,
                    'is_primary' => false,
                ]);
            }

            DB::table('workspace_menu_items')->where('id', $combined->id)->delete();
        }
    }

    private function createSchoolSettingsItems(?int $rolesViewId, int $permissionsViewId): void
    {
        $rolesItemId = DB::table('workspace_menu_items')->insertGetId([
            'label' => 'Roles',
            'icon' => 'users',
            'route' => 'school-admin.operations.screen',
            'params' => json_encode(['module' => 'settings', 'screen' => 'roles']),
            'portal' => null,
            'section' => null,
            'parent_label' => null,
            'item_key' => 'school-roles',
            'permission_id' => $rolesViewId,
            'is_active' => true,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $permissionsItemId = DB::table('workspace_menu_items')->insertGetId([
            'label' => 'Permissions',
            'icon' => 'shield',
            'route' => 'school-admin.operations.screen',
            'params' => json_encode(['module' => 'settings', 'screen' => 'permissions']),
            'portal' => null,
            'section' => null,
            'parent_label' => null,
            'item_key' => 'school-permissions',
            'permission_id' => $permissionsViewId,
            'is_active' => true,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $settingsItemIds = DB::table('workspace_menu_items')
            ->where('label', 'Settings')
            ->where('route', 'school-admin.operations.index')
            ->pluck('id')
            ->all();

        $globalRoleIds = DB::table('roles')->whereNull('tenant_id')->pluck('id');

        foreach ($globalRoleIds as $roleId) {
            $assignments = DB::table('role_menu_items')
                ->where('role_id', $roleId)
                ->where('placement', 'nav')
                ->get(['menu_item_id', 'position']);

            if ($assignments->isEmpty()) {
                continue;
            }

            $settingsPosition = $assignments
                ->whereIn('menu_item_id', $settingsItemIds)
                ->min('position');
            $insertAt = $settingsPosition !== null
                ? (int) $settingsPosition
                : (int) $assignments->max('position') + 1;

            DB::table('role_menu_items')
                ->where('role_id', $roleId)
                ->where('placement', 'nav')
                ->where('position', '>=', $insertAt)
                ->increment('position', 2);

            DB::table('role_menu_items')->insert([
                'role_id' => $roleId,
                'menu_item_id' => $rolesItemId,
                'placement' => 'nav',
                'position' => $insertAt,
                'is_primary' => false,
            ]);
            DB::table('role_menu_items')->insert([
                'role_id' => $roleId,
                'menu_item_id' => $permissionsItemId,
                'placement' => 'nav',
                'position' => $insertAt + 1,
                'is_primary' => false,
            ]);
        }
    }
};
