<?php

namespace App\Auth;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Public self-registration that goes through the unified boundary.
 *
 * Vendor signup is the only public registration (every school workspace is
 * invitation-only); the account it creates signs in through the same
 * UnifiedAuthenticator/SessionTokenService as every other role.
 */
class RegistrationService
{
    /**
     * @param  array{business_name: string, name: string, email: string, phone?: string|null, password: string}  $data
     */
    public function registerVendor(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'vendor',
            ]);

            $baseSlug = Str::slug($data['business_name']);
            $slug = $baseSlug;
            $suffix = 1;
            while ($user->vendor()->where('slug', $slug)->exists() || Vendor::query()->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$suffix++;
            }

            $user->vendor()->create([
                'business_name' => $data['business_name'],
                'slug' => $slug,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'status' => 'pending',
            ]);

            return $user;
        });
    }
}
