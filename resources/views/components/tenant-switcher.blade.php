@if (($tenantMemberships ?? collect())->count() > 1)
    <form class="tenant-workspace-switcher" method="POST" action="{{ route('api.auth.switch-tenant') }}" data-tenant-switch>
        @csrf
        <label class="sr-only" for="tenant-workspace-select">Switch tenant workspace</label>
        <select id="tenant-workspace-select" name="tenant_id" aria-label="Switch tenant workspace">
            @foreach ($tenantMemberships as $membership)
                <option value="{{ $membership->tenant_id }}" @selected((int) $membership->tenant_id === (int) $selectedTenantId)>{{ $membership->tenant->name }}</option>
            @endforeach
        </select>
        <button type="submit">Switch</button>
    </form>
@endif
