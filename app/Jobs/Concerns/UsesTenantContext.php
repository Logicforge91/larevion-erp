<?php

namespace App\Jobs\Concerns;

use App\Models\Tenant;
use App\Support\TenantContext;
use Closure;

trait UsesTenantContext
{
    public ?int $tenantId = null;

    protected function runInTenantContext(Closure $callback): void
    {
        $tenantId = $this->tenantId ?? app(TenantContext::class)->id();
        if (! $tenantId) {
            return;
        }

        $tenant = Tenant::query()->find($tenantId);
        if (! $tenant) {
            return;
        }

        $context = app(TenantContext::class);
        $context->push();
        $context->set($tenant);

        try {
            $callback();
        } finally {
            $context->restore();
        }
    }
}
