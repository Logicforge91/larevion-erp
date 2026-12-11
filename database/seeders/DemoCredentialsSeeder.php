<?php

namespace Database\Seeders;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoCredentialsSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Create the configured demo login users.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        foreach (config('portals.demo_credentials', []) as $moduleKey => $credentials) {
            $module = config('portals.modules.'.$moduleKey, []);
            $role = is_array($module) ? ($module['role'] ?? $moduleKey) : $moduleKey;
            $label = is_array($module) ? ($module['label'] ?? ucfirst($moduleKey)) : ucfirst($moduleKey);

            $user = User::withoutGlobalScope(TenantScope::class)->firstOrNew([
                'email' => $credentials['email'],
            ]);

            $user->forceFill([
                'name' => $label.' Demo',
                'email_verified_at' => now(),
                'password' => $credentials['password'],
                'role' => $role,
                'is_active' => true,
                'school_id' => null,
            ])->save();
        }
    }
}
