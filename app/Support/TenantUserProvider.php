<?php

namespace App\Support;

use App\Models\Scopes\TenantScope;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TenantUserProvider extends EloquentUserProvider
{
    public function __construct(Hasher $hasher, string $model, private TenantContext $tenantContext)
    {
        parent::__construct($hasher, $model);
    }

    /**
     * Create an authentication query that can bootstrap a tenant context.
     *
     * Session authentication runs before tenant resolution on workspace routes.
     * The authenticated user is therefore the trusted input used to resolve the
     * tenant for the rest of the request.
     *
     * @param  Model|null  $model
     * @return Builder<Model>
     */
    protected function newModelQuery($model = null)
    {
        $query = parent::newModelQuery($model);

        return $this->tenantContext->id() === null
            ? $query->withoutGlobalScope(TenantScope::class)
            : $query;
    }
}
