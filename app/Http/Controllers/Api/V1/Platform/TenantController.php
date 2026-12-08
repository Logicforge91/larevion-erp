<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Repositories\TenantRepository;
use App\Services\TenantProvisioningService;
use App\Services\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TenantController extends Controller
{
    public function index(TenantRepository $tenants): JsonResponse
    {
        Gate::authorize('viewAny', Tenant::class);

        return response()->json($tenants->paginate());
    }

    public function store(Request $request, TenantProvisioningService $provisioning): JsonResponse
    {
        Gate::authorize('create', Tenant::class);
        $data = $request->validate(['name' => ['required', 'string', 'max:150'], 'slug' => ['sometimes', 'string', 'max:100', 'alpha_dash'], 'limits' => ['sometimes', 'array']]);
        $tenant = $provisioning->register($data, $request->user());

        return response()->json(['data' => $tenant->load(['domains', 'schools'])], 201);
    }

    public function show(Tenant $tenant, TenantRepository $tenants): JsonResponse
    {
        Gate::authorize('view', $tenant);

        return response()->json(['data' => $tenants->findOrFail((int) $tenant->getKey())]);
    }

    public function update(Request $request, Tenant $tenant, TenantService $service): JsonResponse
    {
        Gate::authorize('update', $tenant);
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:150'], 'limits' => ['sometimes', 'array'], 'limits.*' => ['integer', 'min:0']]);

        return response()->json(['data' => $service->update($tenant, $data)]);
    }

    public function activate(Tenant $tenant, TenantService $service): JsonResponse
    {
        Gate::authorize('update', $tenant);

        return response()->json(['data' => $service->changeStatus($tenant, 'active')]);
    }

    public function suspend(Tenant $tenant, TenantService $service): JsonResponse
    {
        Gate::authorize('update', $tenant);

        return response()->json(['data' => $service->changeStatus($tenant, 'suspended')]);
    }

    public function terminate(Tenant $tenant, TenantService $service): JsonResponse
    {
        Gate::authorize('update', $tenant);

        return response()->json(['data' => $service->changeStatus($tenant, 'terminated')]);
    }

    public function export(Tenant $tenant, TenantService $service)
    {
        Gate::authorize('view', $tenant);

        return $service->export($tenant);
    }
}
