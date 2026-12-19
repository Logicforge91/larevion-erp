<?php

use Database\Seeders\PermissionSeeder;
use Database\Seeders\WorkspaceMenuSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        app(PermissionSeeder::class)->run();
        app(WorkspaceMenuSeeder::class)->run();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep the refreshed authorization data in place during rollback.
    }
};
