<?php

namespace Database\Seeders;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoCredentialsSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Create the configured demo login users.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command->info('Skipping: not local/testing environment');

            return;
        }

        $credentials = config('portals.demo_credentials', []);
        $this->command->info('Found '.count($credentials).' demo credentials');

        foreach ($credentials as $moduleKey => $cred) {
            if (! is_array($cred) || blank($cred['email'] ?? null) || blank($cred['password'] ?? null)) {
                $this->command->warn("Skipping {$moduleKey}: DEMO credentials are not configured.");

                continue;
            }

            $module = config('portals.modules.'.$moduleKey, []);
            $role = is_array($module) ? ($module['role'] ?? $moduleKey) : $moduleKey;
            $label = is_array($module) ? ($module['label'] ?? ucfirst($moduleKey)) : ucfirst($moduleKey);

            $this->command->info("Processing: {$moduleKey} -> {$cred['email']} (role: {$role})");

            $user = User::withoutGlobalScope(TenantScope::class)->firstOrNew([
                'email' => $cred['email'],
            ]);

            $this->command->info('  User exists: '.($user->exists ? 'yes' : 'no'));

            $user->forceFill([
                'name' => $label.' Demo',
                'email_verified_at' => now(),
                'password' => Hash::make($cred['password']),
                'role' => $role,
                'is_active' => true,
                'school_id' => null,
            ])->save();

            $this->command->info("  Saved: {$user->email} (ID: {$user->id})");
        }
    }
}
