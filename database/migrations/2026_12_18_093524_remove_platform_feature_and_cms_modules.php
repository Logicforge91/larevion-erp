<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $menuItemIds = collect();

        if (Schema::hasTable('workspace_menu_items')) {
            $menuItemIds = DB::table('workspace_menu_items')
                ->where(function (Builder $query): void {
                    $query->whereIn('item_key', ['feature-management', 'website-cms'])
                        ->orWhereIn('label', ['Feature Management', 'Website & CMS']);
                })
                ->pluck('id');

            if ($menuItemIds->isNotEmpty() && Schema::hasTable('role_menu_items')) {
                DB::table('role_menu_items')->whereIn('menu_item_id', $menuItemIds)->delete();
            }

            if ($menuItemIds->isNotEmpty()) {
                DB::table('workspace_menu_items')->whereIn('id', $menuItemIds)->delete();
            }
        }

        $permissionNames = [
            'platform.features.view',
            'platform.features.manage',
            'platform.features.enable',
            'platform.features.disable',
            'platform.website_cms.manage',
        ];

        if (! Schema::hasTable('permissions')) {
            return;
        }

        $permissionIds = DB::table('permissions')->whereIn('name', $permissionNames)->pluck('id');

        if ($permissionIds->isEmpty()) {
            return;
        }

        foreach (['role_permissions', 'user_permissions', 'route_permission_requirements'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->whereIn('permission_id', $permissionIds)->delete();
            }
        }

        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }

    public function down(): void {}
};
