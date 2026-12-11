<?php

namespace App\Http\Controllers;

use App\Models\FeatureFlag;
use App\Models\Tenant;
use App\Services\PlatformAuditService;
use App\Services\TenantProvisioningService;
use App\Services\TenantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TenantDirectoryController extends Controller
{
    public function store(Request $request, TenantProvisioningService $provisioning, PlatformAuditService $audit): RedirectResponse
    {
        Gate::authorize('create', Tenant::class);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:100', 'alpha_dash'],
            'limits.students' => ['nullable', 'integer', 'min:0'],
            'limits.users' => ['nullable', 'integer', 'min:0'],
            'limits.branches' => ['nullable', 'integer', 'min:0'],
        ]);

        $tenant = $provisioning->register([
            'name' => $data['name'],
            'slug' => $data['slug'] ?? null,
            'limits' => array_filter($data['limits'] ?? [], fn ($value): bool => $value !== null),
        ], $request->user());
        $audit->record($request, 'platform.tenant.created', $tenant);

        return redirect()->route('super-admin.module', ['module' => 'tenants'])->with('status', "Workspace {$tenant->name} created.");
    }

    public function update(Request $request, Tenant $tenant, TenantService $service, PlatformAuditService $audit): RedirectResponse
    {
        Gate::authorize('update', $tenant);
        $request->merge(['domain' => filled($request->input('domain')) ? strtolower(trim((string) $request->input('domain'))) : null]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'domain' => [
                'nullable', 'string', 'max:253',
                'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z]{2,63}$/i',
                Rule::unique('tenant_domains', 'domain')->where(fn ($query) => $query->where('tenant_id', '!=', $tenant->id)),
            ],
            'limits.students' => ['required', 'integer', 'min:0'],
            'limits.users' => ['required', 'integer', 'min:0'],
            'limits.branches' => ['required', 'integer', 'min:0'],
            'features' => ['sometimes', 'array'],
            'features.*' => ['string', 'max:100'],
        ]);
        $featureNames = FeatureFlag::query()->where('is_active', true)->orderBy('sort_order')->pluck('key')->all();
        $enabledFeatures = $data['features'] ?? [];
        validator(['features' => $enabledFeatures], ['features.*' => [Rule::in($featureNames)]])->validate();

        $service->update($tenant, [
            'name' => $data['name'],
            'limits' => $data['limits'],
            'domains' => filled($data['domain'] ?? null) ? [$data['domain']] : [],
            'features' => collect($featureNames)->map(fn (string $feature): array => [
                'feature' => $feature,
                'enabled' => in_array($feature, $enabledFeatures, true),
            ])->all(),
        ]);
        $audit->record($request, 'platform.tenant.updated', $tenant, ['features' => $enabledFeatures]);

        return back()->with('status', "Workspace {$tenant->name} settings saved.");
    }

    public function activate(Request $request, Tenant $tenant, TenantService $service, PlatformAuditService $audit): RedirectResponse
    {
        Gate::authorize('update', $tenant);
        $service->changeStatus($tenant, 'active');
        $audit->record($request, 'platform.tenant.activated', $tenant);

        return back()->with('status', "Workspace {$tenant->name} activated.");
    }

    public function verifyDomain(Request $request, Tenant $tenant, int $domain, TenantService $service, PlatformAuditService $audit): RedirectResponse
    {
        Gate::authorize('update', $tenant);
        $service->verifyDomain($tenant, $domain);
        $audit->record($request, 'platform.tenant.domain_verified', $tenant, ['domain_id' => $domain]);

        return back()->with('status', 'Domain verification completed.');
    }

    public function suspend(Request $request, Tenant $tenant, TenantService $service, PlatformAuditService $audit): RedirectResponse
    {
        Gate::authorize('update', $tenant);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $service->changeStatus($tenant, 'suspended', $data['reason'] ?? null);
        $audit->record($request, 'platform.tenant.suspended', $tenant, ['reason' => $data['reason'] ?? null]);

        return back()->with('status', "Workspace {$tenant->name} suspended. Its records remain stored.");
    }
}
