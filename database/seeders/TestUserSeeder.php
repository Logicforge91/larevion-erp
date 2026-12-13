<?php

namespace Database\Seeders;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestUserSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $user = User::withoutGlobalScope(TenantScope::class)->firstOrNew([
            'email' => 'test@test.com',
        ]);

        $user->forceFill([
            'name' => 'Test User',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => 'test',
            'is_active' => true,
            'school_id' => null,
        ])->save();

        echo "Created user: " . $user->email . " (ID: " . $user->id . ")\n";
    }
}