<?php

namespace App\Support;

use App\Models\Tenant;

final class TenantContext
{
    private ?Tenant $tenant = null;

    /** @var array<int, Tenant|null> */
    private array $previousTenants = [];

    public function set(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->getKey();
    }

    public function clear(): void
    {
        $this->tenant = null;
    }

    public function push(): void
    {
        $this->previousTenants[] = $this->tenant;
    }

    public function restore(): void
    {
        $this->tenant = array_pop($this->previousTenants);
    }
}
