<?php

namespace App\Repositories\Contracts;

use App\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TenantRepositoryInterface
{
    public function paginate(int $perPage = 25, ?string $status = null, ?string $plan = null, ?string $search = null): LengthAwarePaginator;

    public function findOrFail(int $id): Tenant;
}
