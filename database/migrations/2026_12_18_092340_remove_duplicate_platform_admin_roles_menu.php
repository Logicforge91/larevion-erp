<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove the combined Platform Admin item after Roles and Permissions were
     * split into separately permission-gated destinations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('workspace_menu_items')) {
            return;
        }

        $menuItemIds = DB::table('workspace_menu_items')
            ->where('portal', 'platform_menu')
            ->where(function (Builder $query): void {
                $query->whereIn('item_key', ['platform-roles-permissions', 'roles-permissions'])
                    ->orWhereIn('label', ['Roles & permissions', 'Roles & Permissions']);
            })
            ->pluck('id');

        if ($menuItemIds->isEmpty()) {
            return;
        }

        if (Schema::hasTable('role_menu_items')) {
            DB::table('role_menu_items')->whereIn('menu_item_id', $menuItemIds)->delete();
        }

        DB::table('workspace_menu_items')->whereIn('id', $menuItemIds)->delete();
    }

    /**
     * Restore is intentionally empty because the combined destination is
     * superseded by the separate Roles and Permissions menu items.
     */
    public function down(): void {}
};
