<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, array<string, mixed>> */
    private const MENU_ITEMS = [
        'roles' => [
            'label' => 'Roles',
            'icon' => 'users',
            'params' => ['module' => 'roles', 'workspace' => 'platform'],
            'permission' => 'roles.view',
            'sort_order' => 9,
        ],
        'permissions' => [
            'label' => 'Permissions',
            'icon' => 'shield',
            'params' => ['module' => 'permissions', 'workspace' => 'platform'],
            'permission' => 'permissions.view',
            'sort_order' => 10,
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('workspace_menu_items') || ! Schema::hasTable('role_menu_items')) {
            return;
        }

        $roleId = DB::table('roles')
            ->whereNull('tenant_id')
            ->where('slug', 'super_admin')
            ->value('id');

        if (! $roleId) {
            return;
        }

        $permissionIds = $this->ensurePermissions();
        $menuItemIds = [];

        foreach (self::MENU_ITEMS as $key => $item) {
            $values = [
                'label' => $item['label'],
                'icon' => $item['icon'],
                'route' => 'super-admin.module',
                'params' => json_encode($item['params']),
                'portal' => 'platform_menu',
                'section' => 'Administration',
                'parent_label' => null,
                'item_key' => $key,
                'permission_id' => $permissionIds[$item['permission']],
                'is_active' => true,
                'sort_order' => $item['sort_order'],
                'updated_at' => now(),
            ];

            $menuItemId = DB::table('workspace_menu_items')
                ->where('portal', 'platform_menu')
                ->where('item_key', $key)
                ->value('id');

            if ($menuItemId) {
                DB::table('workspace_menu_items')->where('id', $menuItemId)->update($values);
            } else {
                $menuItemId = DB::table('workspace_menu_items')->insertGetId([...$values, 'created_at' => now()]);
            }

            $menuItemIds[$key] = (int) $menuItemId;
        }

        $this->syncPlatformMenuOrder((int) $roleId, $menuItemIds);
    }

    public function down(): void
    {
        if (! Schema::hasTable('workspace_menu_items')) {
            return;
        }

        $menuItemIds = DB::table('workspace_menu_items')
            ->where('portal', 'platform_menu')
            ->whereIn('item_key', array_keys(self::MENU_ITEMS))
            ->pluck('id');

        if (Schema::hasTable('role_menu_items')) {
            DB::table('role_menu_items')->whereIn('menu_item_id', $menuItemIds)->delete();
        }

        DB::table('workspace_menu_items')->whereIn('id', $menuItemIds)->delete();
    }

    /** @return array<string, int> */
    private function ensurePermissions(): array
    {
        $permissionIds = [];
        foreach (['roles.view' => 'View roles and their permission assignments.', 'permissions.view' => 'View the permission catalogue and endpoint mappings.'] as $name => $description) {
            $permissionId = DB::table('permissions')->where('name', $name)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'name' => $name,
                    'module' => explode('.', $name, 2)[0],
                    'action' => 'view',
                    'description' => $description,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $permissionIds[$name] = (int) $permissionId;
        }

        return $permissionIds;
    }

    /** @param array<string, int> $menuItemIds */
    private function syncPlatformMenuOrder(int $roleId, array $menuItemIds): void
    {
        $targetIds = array_values($menuItemIds);
        $assignments = DB::table('role_menu_items as assignments')
            ->join('workspace_menu_items as items', 'items.id', '=', 'assignments.menu_item_id')
            ->where('assignments.role_id', $roleId)
            ->where('assignments.placement', 'platform_menu')
            ->whereNotIn('assignments.menu_item_id', $targetIds)
            ->orderBy('assignments.position')
            ->orderBy('items.sort_order')
            ->get(['assignments.menu_item_id', 'assignments.is_primary', 'items.item_key']);

        $orderedIds = $assignments->pluck('menu_item_id')->map(fn ($id): int => (int) $id)->values()->all();
        $marketplaceIndex = $assignments->search(fn (object $assignment): bool => $assignment->item_key === 'marketplace');
        $insertAt = $marketplaceIndex === false ? count($orderedIds) : $marketplaceIndex + 1;
        array_splice($orderedIds, $insertAt, 0, $targetIds);

        $primaryItemId = $assignments->firstWhere('is_primary', true)?->menu_item_id;
        DB::table('role_menu_items')->where('role_id', $roleId)->where('placement', 'platform_menu')->delete();

        foreach ($orderedIds as $position => $menuItemId) {
            DB::table('role_menu_items')->insert([
                'role_id' => $roleId,
                'menu_item_id' => $menuItemId,
                'placement' => 'platform_menu',
                'position' => $position,
                'is_primary' => $primaryItemId !== null && (int) $primaryItemId === (int) $menuItemId,
            ]);
        }
    }
};
