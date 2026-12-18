@php($accessSection = $accessSection ?? $module ?? 'roles')
@if (in_array($accessSection, ['roles', 'roles-permissions'], true))
<section class="module-card">
    <h2>Roles</h2>
    <form method="GET" action="{{ route('super-admin.module', ['module' => 'roles']) }}">
        <label>Role to manage
            <select name="edit_role">
                <option value="">New role</option>
                @foreach ($moduleRows as $role)
                    <option value="{{ $role->id }}" @selected($editRole?->id === $role->id)>{{ $role->name }} · {{ $role->tenant?->name ?? 'Platform' }}</option>
                @endforeach
            </select>
        </label>
        <button class="operations-row-button">Open role</button>
    </form>
    <form class="module-form" method="POST" action="{{ $editRole ? route('super-admin.roles.update', $editRole->id) : route('super-admin.roles.store') }}">
        @csrf
        @if ($editRole) @method('PATCH') @endif
        <label>Role name<input name="name" maxlength="100" required value="{{ $editRole?->name }}"></label>
        @if (! $editRole)
            <label>Role key<input name="slug" maxlength="100" required></label>
            <label>Scope<select name="tenant_id"><option value="">Platform</option>
                @foreach ($accessTenants as $tenant)<option value="{{ $tenant->id }}">{{ $tenant->name }}</option>@endforeach
            </select></label>
        @else
            <p>{{ $editRole->slug }} · {{ $editRole->tenant?->name ?? 'Platform' }}</p>
        @endif
        <label>Description<textarea name="description" maxlength="2000">{{ $editRole?->description }}</textarea></label>
        @if ($editRole?->slug === 'super_admin')
            <p>Platform admins have full platform access.</p>
        @else
            @foreach ($permissions->groupBy('module') as $moduleName => $items)
                <fieldset><legend>{{ str($moduleName)->headline() }}</legend>
                    @foreach ($items as $permission)
                        <label><input type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked($editRole?->permissions->contains($permission->id))> {{ $permission->name }}</label>
                    @endforeach
                </fieldset>
            @endforeach
        @endif
        <button class="ui-button ui-button--primary">{{ $editRole ? 'Save role' : 'Create role' }}</button>
    </form>
    @if ($menuOptions->isNotEmpty())
        @foreach (['nav' => 'Sidebar menu', 'quick_actions' => 'Quick actions', 'platform_menu' => 'Platform Admin sidebar', 'vendor' => 'Vendor sidebar', 'marketplace' => 'Marketplace sidebar'] as $placement => $heading)
            @continue(($placement === 'platform_menu' && $editRole->slug !== 'super_admin') || ($placement === 'vendor' && $editRole->slug !== 'vendor') || (in_array($placement, ['nav', 'quick_actions']) && !in_array($editRole->slug, array_column(config('edunexa.workspaces'), 'role'))))
            <form class="module-form" method="POST" action="{{ route('super-admin.roles.menus', $editRole->id) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="placement" value="{{ $placement }}">
                <label>{{ $heading }} for {{ $editRole->name }}
                    <select name="items[]" multiple size="10">
                        @foreach ($menuOptions->where('portal', in_array($placement, ['nav', 'quick_actions']) ? null : $placement) as $option)
                            <option value="{{ $option->id }}" @selected($assignedMenus->get($placement, collect())->contains('menu_item_id', $option->id))>{{ $option->label }} ? {{ $option->route }} {{ implode(', ', json_decode($option->params, true)) }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="ui-button ui-button--primary">Save {{ strtolower($heading) }}</button>
            </form>
        @endforeach
        <form class="module-form" method="POST" action="{{ route('super-admin.menu-permission.update') }}">
            @csrf @method('PATCH')
            <h3>Menu visibility across roles</h3>
            <label>Menu item<select name="item_id" required>
                @foreach ($menuOptions as $item)
                    <option value="{{ $item->id }}">{{ $item->portal ?? 'Workspace' }} ? {{ $item->label }} ? {{ $item->route }} {{ implode(', ', json_decode($item->params, true)) }} ? {{ $permissions->find($item->permission_id)?->name ?? 'Route permissions only' }}</option>
                @endforeach
            </select></label>
            <label>Required permission<select name="permission_id">
                <option value="">Route permissions only</option>
                @foreach ($permissions as $permission)<option value="{{ $permission->id }}">{{ $permission->name }}</option>@endforeach
            </select></label>
            <button class="ui-button ui-button--primary">Save menu permission</button>
        </form>
    @endif
    @if ($editRole && ! $editRole->is_system && $editRole->slug !== 'super_admin')
        <form method="POST" action="{{ route('super-admin.roles.destroy', $editRole->id) }}" data-confirm="Delete this role?">
            @csrf @method('DELETE')
            <button class="operations-row-button operations-row-button--danger">Delete role</button>
        </form>
    @endif
</section>
@endif
@if (in_array($accessSection, ['permissions', 'roles-permissions'], true))
<section class="module-card">
    <h2>Permission catalogue</h2>
    <form method="GET" action="{{ route('super-admin.module', ['module' => 'permissions']) }}">
        <label>Permission to manage<select name="edit_permission">
            <option value="">New permission</option>
            @foreach ($permissions as $permission)
                <option value="{{ $permission->id }}" @selected($editPermission?->id === $permission->id)>{{ $permission->name }}</option>
            @endforeach
        </select></label>
        <button class="operations-row-button">Open permission</button>
    </form>
    <form class="module-form" method="POST" action="{{ $editPermission ? route('super-admin.permissions.update', $editPermission->id) : route('super-admin.permissions.store') }}">
        @csrf
        @if ($editPermission) @method('PATCH') @endif
        <label>Permission key<input name="name" value="{{ $editPermission?->name }}" placeholder="library.view" maxlength="120" required @readonly($editPermission)></label>
        <label>Description<textarea name="description" maxlength="2000">{{ $editPermission?->description }}</textarea></label>
        <button class="ui-button ui-button--primary">{{ $editPermission ? 'Save permission' : 'Create permission' }}</button>
    </form>
    @if ($editPermission)
        <form method="POST" action="{{ route('super-admin.permissions.destroy', $editPermission->id) }}" data-confirm="Delete this permission?">
            @csrf @method('DELETE')
            <button class="operations-row-button operations-row-button--danger">Delete permission</button>
        </form>
    @endif
</section>
<section class="module-card">
    <h2>Access requirements</h2>
    <form method="GET" action="{{ route('super-admin.module', ['module' => 'permissions']) }}">
        <label>Route, module or action<select name="endpoint" required>
            <option value="">Choose an action</option>
            @foreach ($endpoints as $option)
                <option @selected($endpoint === $option)>{{ $option }}</option>
            @endforeach
        </select></label>
        <button class="operations-row-button">Open action</button>
    </form>
    @if ($endpointPermissions->isNotEmpty())
        <form class="module-form" method="POST" action="{{ route('super-admin.endpoint.update') }}">
            @csrf @method('PATCH')
            <input type="hidden" name="endpoint" value="{{ $endpoint }}">
            <label>Required permissions for {{ $endpoint }}
                <select name="permissions[]" multiple required size="12">
                    @foreach ($permissions as $permission)
                        <option value="{{ $permission->id }}" @selected($endpointPermissions->contains($permission->id))>{{ $permission->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="ui-button ui-button--primary">Save required permissions</button>
        </form>
    @endif
</section>
@endif
