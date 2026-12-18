<?php

use Database\Seeders\WorkspaceMenuSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles')
            || ! Schema::hasTable('permissions')
            || ! Schema::hasTable('role_permissions')
            || ! Schema::hasTable('workspace_menu_items')
            || ! Schema::hasTable('role_menu_items')) {
            return;
        }

        app(WorkspaceMenuSeeder::class)->run();
    }

    public function down(): void
    {
        // The canonical navigation replaces legacy role assignments and is
        // intentionally not restored during rollback.
    }
};
