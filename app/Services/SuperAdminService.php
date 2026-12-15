<?php

namespace App\Services;

use App\Models\User;
use Spatie\Permission\Models\Role as SpatieRole;

class SuperAdminService
{
    public const ROLE = 'super_admin';

    public function isSuperAdmin(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->hasRole(self::ROLE)) {
            return true;
        }

        return $user->role === self::ROLE;
    }

    public function ensureRole(): SpatieRole
    {
        return SpatieRole::firstOrCreate(
            ['name' => self::ROLE, 'guard_name' => 'web'],
        );
    }

    public function grant(User $user): void
    {
        $this->ensureRole();
        $user->assignRole(self::ROLE);
    }

    public function revoke(User $user): void
    {
        $user->removeRole(self::ROLE);
    }
}
