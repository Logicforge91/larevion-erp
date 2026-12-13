<?php

namespace App\Support;

class WorkspaceRegistry
{
    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        // The 11 EduNexa ERP workspaces plus the marketplace vendor
        // workspace, which keeps its own sign-in entry point
        // (/vendor/login) even though it is not one of the 11.
        $vendor = config('edunexa.vendor_workspace');

        return is_array($vendor)
            ? [...self::edunexaWorkspaces(), 'vendor' => $vendor]
            : self::edunexaWorkspaces();
    }

    /** @return array<string, mixed>|null */
    public static function find(string $key): ?array
    {
        return self::edunexaWorkspace($key);
    }

    /** @return array<string, mixed>|null */
    public static function forRole(?string $role): ?array
    {
        return self::edunexaWorkspaceForRole($role);
    }

    /** @return array<string, array<string, mixed>> */
    public static function invitationWorkspaces(): array
    {
        $invitationRoles = config('edunexa.invitation_roles', []);

        return array_intersect_key(self::edunexaWorkspaces(), array_flip($invitationRoles));
    }

    /** @return array<string, array<string, mixed>> */
    public static function publicRegistrationWorkspaces(): array
    {
        return array_filter(self::edunexaWorkspaces(), fn (array $ws) => $ws['public'] ?? false);
    }

    /** @return list<string> */
    public static function invitableRoles(): array
    {
        return array_values(array_unique(array_column(self::invitationWorkspaces(), 'role')));
    }

    /**
     * EduNexa single-dashboard workspaces (config/edunexa.php), keyed by the
     * exact specification keys: platform, school_owner, school_admin,
     * principal, teacher, student, parent, accountant, hr, librarian,
     * transport_manager.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function edunexaWorkspaces(): array
    {
        return config('edunexa.workspaces', []);
    }

    /** @return array<string, mixed>|null */
    public static function edunexaWorkspace(?string $key): ?array
    {
        if ($key === null) {
            return null;
        }

        return self::edunexaWorkspaces()[$key] ?? null;
    }

    /** @return array<string, mixed>|null */
    public static function edunexaWorkspaceForRole(?string $role): ?array
    {
        if ($role === null) {
            return null;
        }

        foreach (self::edunexaWorkspaces() as $key => $workspace) {
            if (($workspace['role'] ?? null) === $role) {
                return $workspace;
            }
        }

        return null;
    }

    /** @return string|null EduNexa workspace key for a stored user role. */
    public static function edunexaKeyForRole(?string $role): ?string
    {
        if ($role === null) {
            return null;
        }

        foreach (self::edunexaWorkspaces() as $key => $workspace) {
            if (($workspace['role'] ?? null) === $role) {
                return $key;
            }
        }

        return null;
    }

    /** @return list<string> The 11 EduNexa workspace keys, in display order. */
    public static function edunexaKeys(): array
    {
        return array_keys(self::edunexaWorkspaces());
    }
}
