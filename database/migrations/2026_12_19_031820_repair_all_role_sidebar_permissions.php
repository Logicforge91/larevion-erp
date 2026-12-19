<?php

use Database\Seeders\PermissionSeeder;
use Database\Seeders\WorkspaceMenuSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // The canonical menu seeder can only replace the legacy sidebar
        // assignments after every role-scoped permission exists. Earlier
        // migrations created the menu rows before the seeder catalogue was
        // available, leaving stale entries that could link to 403 pages.
        app(PermissionSeeder::class)->run();
        app(WorkspaceMenuSeeder::class)->run();
    }

    public function down(): void
    {
        // Keep the repaired permissions and menu assignments in place during
        // rollback because they are shared authorization data.
    }
};
