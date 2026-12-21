<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Http\Controllers\Controller;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\TenantProvisioningService;
use App\Services\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TenantController extends Controller
{
    public function index(Request $request, TenantRepositoryInterface $tenants): JsonResponse
    {
        Gate::authorize('viewAny', Tenant::class);
        $filters = $request->validate([
            'status' => ['sometimes', 'nullable', Rule::in(['active', 'pending_activation', 'suspended', 'terminated'])],
            'plan' => ['sometimes', 'nullable', 'string', 'max:60'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return response()->json($tenants->paginate(
            $filters['per_page'] ?? 25,
            $filters['status'] ?? null,
            $filters['plan'] ?? null,
            $filters['search'] ?? null,
        ));
    }

    public function store(Request $request, TenantProvisioningService $provisioning): JsonResponse
    {
        Gate::authorize('create', Tenant::class);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['sometimes', 'string', 'max:100', 'alpha_dash'],
            'limits' => ['sometimes', 'array'],
            'limits.students' => ['sometimes', 'integer', 'min:0'],
            'limits.users' => ['sometimes', 'integer', 'min:0'],
            'limits.branches' => ['sometimes', 'integer', 'min:0'],
        ]);
        $tenant = $provisioning->register($data, $request->user());

        return response()->json(['data' => $tenant->load([
            'domains' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            'schools',
        ])], 201);
    }

    public function show(Tenant $tenant, TenantRepositoryInterface $tenants): JsonResponse
    {
        Gate::authorize('view', $tenant);

        return response()->json(['data' => $tenants->findOrFail((int) $tenant->getKey())]);
    }

    public function update(Request $request, Tenant $tenant, TenantService $service): JsonResponse
    {
        Gate::authorize('update', $tenant);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            'limits' => ['sometimes', 'array'],
            'limits.students' => ['sometimes', 'integer', 'min:0'],
            'limits.users' => ['sometimes', 'integer', 'min:0'],
            'limits.branches' => ['sometimes', 'integer', 'min:0'],
            'features' => ['sometimes', 'array'],
            'features.*.feature' => ['required', 'string', 'max:100'],
            'features.*.enabled' => ['required', 'boolean'],
            'domains' => ['sometimes', 'array', 'max:20'],
            'domains.*' => ['required', 'string', 'max:253', 'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i'],
        ]);

        $updatedTenant = $service->update($tenant, $data);

        return response()->json([
            'success' => true,
            'data' => $updatedTenant->load([
                'domains' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                'features' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            ]),
            'meta' => ['verification_challenges' => $updatedTenant->domains()->withoutGlobalScope(TenantScope::class)->whereNull('verified_at')->whereNotNull('verification_token')->get(['id', 'domain', 'verification_token'])],
        ]);
    }

    public function activate(Tenant $tenant, TenantService $service): JsonResponse
    {
        Gate::authorize('update', $tenant);

        return response()->json(['data' => $service->changeStatus($tenant, 'active')]);
    }

    public function suspend(Request $request, Tenant $tenant, TenantService $service): JsonResponse
    {
        Gate::authorize('update', $tenant);
        $data = $request->validate(['reason' => ['sometimes', 'nullable', 'string', 'max:500']]);

        return response()->json(['data' => $service->changeStatus($tenant, 'suspended', $data['reason'] ?? null)]);
    }

    public function verifyDomain(Tenant $tenant, int $domain, TenantService $service): JsonResponse
    {
        Gate::authorize('update', $tenant);

        return response()->json(['data' => $service->verifyDomain($tenant, $domain)]);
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
