<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('workspace_menu_items') || ! Schema::hasTable('role_menu_items')) {
            return;
        }

        $permissionId = DB::table('permissions')->where('name', 'platform.approvals.view')->value('id');
        $roleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'super_admin')->value('id');
        if (! $permissionId || ! $roleId) {
            return;
        }

        $values = [
            'label' => 'Approval Workflows',
            'icon' => 'check',
            'route' => 'super-admin.module',
            'params' => json_encode(['module' => 'approval-workflows', 'workspace' => 'platform']),
            'portal' => 'platform_menu',
            'section' => 'Administration',
            'parent_label' => null,
            'item_key' => 'approval-workflows',
            'permission_id' => $permissionId,
            'is_active' => true,
            'sort_order' => 15,
            'updated_at' => now(),
        ];
        $itemId = DB::table('workspace_menu_items')->where('portal', 'platform_menu')->where('item_key', 'approval-workflows')->value('id');
        if ($itemId) {
            DB::table('workspace_menu_items')->where('id', $itemId)->update($values);
        } else {
            $itemId = DB::table('workspace_menu_items')->insertGetId([...$values, 'created_at' => now()]);
        }

        $assignmentExists = DB::table('role_menu_items')->where('role_id', $roleId)->where('menu_item_id', $itemId)->where('placement', 'platform_menu')->exists();
        if (! $assignmentExists) {
            $position = (int) (DB::table('role_menu_items')->where('role_id', $roleId)->where('placement', 'platform_menu')->max('position') ?? -1) + 1;
            DB::table('role_menu_items')->insert([
                'role_id' => $roleId,
                'menu_item_id' => $itemId,
                'placement' => 'platform_menu',
                'position' => $position,
                'is_primary' => false,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('workspace_menu_items')) {
            return;
        }

        $itemIds = DB::table('workspace_menu_items')->where('portal', 'platform_menu')->where('item_key', 'approval-workflows')->pluck('id');
        if (Schema::hasTable('role_menu_items')) {
            DB::table('role_menu_items')->whereIn('menu_item_id', $itemIds)->delete();
        }
        DB::table('workspace_menu_items')->whereIn('id', $itemIds)->delete();
    }
};
