<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4: the `school-admin.dashboard` route name (/workspace alias) was
 * removed in favour of the canonical `dashboard` route. Rows seeded by
 * 2026_12_13_145511_integrate_portal_menu_items still point at the removed
 * name, which would fail SidebarNavigationTest and menu rendering
 * (route names are resolved through the named-route helper). Rewrite them
 * to the canonical route; the historical migration is left untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('workspace_menu_items')) {
            return;
        }

        DB::table('workspace_menu_items')
            ->where('route', 'school-admin.dashboard')
            ->update(['route' => 'dashboard']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('workspace_menu_items')) {
            return;
        }

        DB::table('workspace_menu_items')
            ->where('route', 'dashboard')
            ->where('item_key', 'school-admin-portal')
            ->update(['route' => 'school-admin.dashboard']);
    }
};
