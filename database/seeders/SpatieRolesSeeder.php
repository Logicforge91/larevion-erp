<?php

namespace Database\Seeders;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role as SpatieRole;

class SpatieRolesSeeder extends Seeder
{
    public function run(): void
    {
        $slugs = ['super_admin', 'school_admin', 'principal', 'teacher', 'student', 'parent', 'accountant', 'hr', 'librarian', 'transport_manager', 'vendor', 'school_owner'];

        foreach ($slugs as $slug) {
            SpatieRole::firstOrCreate(['name' => $slug, 'guard_name' => 'web']);
        }

        User::withoutGlobalScope(TenantScope::class)->chunk(200, function ($users): void {
            foreach ($users as $user) {
                if ($user->role && SpatieRole::where('name', $user->role)->where('guard_name', 'web')->exists()) {
                    $user->assignRole($user->role);
                }
            }
        });
    }
}
