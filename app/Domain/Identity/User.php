<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\ValueObjects\Email;
use App\Domain\Identity\ValueObjects\PasswordHash;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $name
 * @property Email $email
 * @property PasswordHash $password
 * @property bool $email_verified
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class User extends Entity
{
    protected $fillable = [
        'name',
        'email',
        'password',
        'email_verified',
        'remember_token',
    ];

    protected $casts = [
        'email_verified' => 'boolean',
        'password' => 'hashed',
    ];

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot('tenant_id')
            ->withTimestamps();
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions')
            ->withPivot('tenant_id')
            ->withTimestamps();
    }

    public function hasRole(string $roleName, ?string $tenantId = null): bool
    {
        $query = $this->roles()->where('name', $roleName);

        if ($tenantId) {
            $query->wherePivot('tenant_id', $tenantId);
        }

        return $query->exists();
    }

    public function hasPermission(string $permissionName, ?string $tenantId = null): bool
    {
        if ($this->hasRole('super-admin', $tenantId)) {
            return true;
        }

        $query = $this->permissions()->where('name', $permissionName);

        if ($tenantId) {
            $query->wherePivot('tenant_id', $tenantId);
        }

        return $query->exists();
    }

    public function assignRole(string $roleName, ?string $tenantId = null): void
    {
        $role = Role::where('name', $roleName)->firstOrFail();
        $this->roles()->syncWithoutDetaching([
            $role->id => ['tenant_id' => $tenantId],
        ]);
    }

    public function givePermission(string $permissionName, ?string $tenantId = null): void
    {
        $permission = Permission::where('name', $permissionName)->firstOrFail();
        $this->permissions()->syncWithoutDetaching([
            $permission->id => ['tenant_id' => $tenantId],
        ]);
    }
}
