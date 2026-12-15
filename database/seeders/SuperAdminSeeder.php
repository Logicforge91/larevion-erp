<?php

namespace Database\Seeders;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Services\SuperAdminService;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        app(SuperAdminService::class)->ensureRole();

        $admin = User::withoutGlobalScope(TenantScope::class)->where('role', 'super_admin')->first();
        if ($admin) {
            app(SuperAdminService::class)->grant($admin);
        }
    }
}
