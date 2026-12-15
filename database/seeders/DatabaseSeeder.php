<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            WorkspaceMenuSeeder::class,
            DemoCredentialsSeeder::class,
            SuperAdminSeeder::class,
            SpatieRolesSeeder::class,
            SiteContentSeeder::class,
        ]);
    }
}
