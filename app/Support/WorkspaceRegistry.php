<?php

namespace App\Support;

class WorkspaceRegistry
{
    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        return config('portals.modules', []);
    }

    /** @return array<string, mixed>|null */
    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /** @return array<string, mixed>|null */
    public static function forRole(?string $role): ?array
    {
        if ($role === null) {
            return null;
        }

        foreach (self::all() as $workspace) {
            if (($workspace['role'] ?? null) === $role) {
                return $workspace;
            }
        }

        return null;
    }

    /** @return array<string, array<string, mixed>> */
    public static function invitationWorkspaces(): array
    {
        return array_intersect_key(self::all(), array_flip(config('portals.invitation_roles', [])));
    }

    /** @return array<string, array<string, mixed>> */
    public static function publicRegistrationWorkspaces(): array
    {
        return array_intersect_key(self::all(), ['vendor' => true]);
    }

    /** @return list<string> */
    public static function invitableRoles(): array
    {
        return array_values(array_unique(array_column(self::invitationWorkspaces(), 'role')));
    }
}
