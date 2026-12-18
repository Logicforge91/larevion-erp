@props([
    'tenantOptions' => [],
    'selectedTenantId' => null,
    'schoolOptions' => [],
    'selectedSchoolId' => null,
    'tenantMemberships' => null,
])

{{-- Tenant + school switchers for the dashboard shell top bar.
     Tenant switching posts to the unified web endpoint (membership-checked
     server-side); school switching reuses the ?school_id= workspace
     mechanism (SchoolWorkspace). Legacy $tenantMemberships collections
     are normalized to the same option shape for BC. --}}
@php
    if (($tenantOptions ?? []) === [] && $tenantMemberships !== null) {
        $tenantOptions = collect($tenantMemberships)
            ->map(fn ($membership) => [
                'id' => (int) $membership->tenant_id,
                'name' => $membership->tenant?->name ?? 'Workspace',
                'selected' => $selectedTenantId !== null && (int) $membership->tenant_id === (int) $selectedTenantId,
            ])
            ->values()
            ->all();
    }
    $tenantOptions = collect($tenantOptions ?? []);
    $schoolOptions = collect($schoolOptions ?? []);
@endphp

@if ($tenantOptions->count() > 1 || $schoolOptions->count() > 1)
    <div class="ex-shell-switchers">
        @if ($tenantOptions->count() > 1)
            <div class="ex-switcher-control ex-switcher-control--tenant">
                <span class="ex-switcher-label">Tenant</span>
                <form class="ex-tenant-switcher" method="POST" action="{{ route('dashboard.tenant.switch', [], false) }}" data-tenant-switch>
                    @csrf
                    <label class="sr-only" for="ex-tenant-select">Switch tenant workspace</label>
                    <select id="ex-tenant-select" name="tenant_id" aria-label="Switch tenant workspace" data-ex-auto-submit>
                        @foreach ($tenantOptions as $option)
                            <option value="{{ $option['id'] }}" @selected(((int) ($option['id'] ?? 0) === (int) $selectedTenantId) || ! empty($option['selected']))>{{ $option['name'] }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        @endif
        @if ($schoolOptions->count() > 1)
            <div class="ex-switcher-control ex-switcher-control--school">
                <span class="ex-switcher-label">School</span>
                <form class="ex-school-switcher" method="GET" action="{{ url()->current() }}">
                    <label class="sr-only" for="ex-school-select">Switch school</label>
                    <select id="ex-school-select" name="school_id" aria-label="Switch school" data-ex-auto-submit>
                        @foreach ($schoolOptions as $option)
                            <option value="{{ $option['id'] }}" @selected(((int) ($option['id'] ?? 0) === (int) $selectedSchoolId) || ! empty($option['selected']))>{{ $option['name'] }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        @endif
    </div>
@endif
