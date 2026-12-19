@php
    $accessSection = $accessSection ?? $module ?? 'roles';
    $showRoles = in_array($accessSection, ['roles', 'roles-permissions'], true);
    $showPermissions = in_array($accessSection, ['permissions', 'roles-permissions'], true);
    $roleIndexUrl = route('super-admin.module', ['module' => 'roles']);
    $permissionIndexUrl = route('super-admin.module', ['module' => 'permissions']);
    $roleModalOpen = $editRole || old('slug') !== null;
    $permissionModalOpen = $editPermission || old('name') !== null;
    $endpointModalOpen = filled($endpoint);
@endphp

@if ($showRoles)
    <section class="access-role-layout" aria-label="Role management">
        <section class="module-card access-crud-card">
            <div class="access-crud-card__header">
                <div>
                    <p class="access-crud-card__eyebrow">Access directory</p>
                    <h2>Roles</h2>
                    <p>Define reusable access profiles for platform and school workspaces.</p>
                </div>
                <button class="ui-button ui-button--outline" type="button" data-modal-open="role-access-modal">New role</button>
            </div>

            <div class="super-admin-table-wrap">
                <table class="data-table super-admin-table access-crud-table">
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Scope</th>
                            <th>Access</th>
                            <th>Status</th>
                            <th><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($moduleRows as $role)
                            <tr>
                                <td>
                                    <strong>{{ $role->name }}</strong>
                                    <small>{{ $role->slug }}</small>
                                </td>
                                <td>{{ $role->tenant?->name ?: 'Platform' }}</td>
                                <td>{{ $role->slug === 'super_admin' ? 'Full platform access' : $role->permissions->count().' permissions' }}</td>
                                <td>
                                    <span class="access-status {{ $role->is_system ? 'access-status--system' : 'access-status--custom' }}">
                                        {{ $role->is_system ? 'System' : 'Custom' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="access-row-actions">
                                        <a class="access-row-action" href="{{ route('super-admin.module', ['module' => 'roles', 'edit_role' => $role->id]) }}">Edit</a>
                                        @if (! $role->is_system && $role->slug !== 'super_admin')
                                            <form method="POST" action="{{ route('super-admin.roles.destroy', ['id' => $role->id]) }}" data-confirm="Delete {{ $role->name }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button class="access-row-action access-row-action--danger" type="submit">Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="listing-empty">
                                        <strong>No roles configured</strong>
                                        <span>Create a role to define workspace access.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="ui-modal {{ $roleModalOpen ? 'is-open' : '' }}" id="role-access-modal" data-super-admin-modal aria-hidden="{{ $roleModalOpen ? 'false' : 'true' }}">
            <div class="ui-modal__backdrop" data-modal-close></div>
            <div class="ui-modal__dialog ui-modal__dialog--wide access-role-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="role-access-title">
                <div class="ui-modal__header">
                <div>
                    <p class="eyebrow">{{ $editRole ? 'Update access' : 'Create access' }}</p>
                    <h2 id="role-access-title">{{ $editRole ? 'Edit role' : 'Create role' }}</h2>
                    <p>{{ $editRole ? 'Update the role identity and permission grants.' : 'Start with a clear role name and assign only the access it needs.' }}</p>
                </div>
                <div class="access-crud-card__header-actions">
                    @if ($moduleRows->isNotEmpty())
                        <form class="access-role-selector" method="GET" action="{{ $roleIndexUrl }}">
                            <label class="access-field" for="access-role-select">
                                <span>View grants for role</span>
                                <select id="access-role-select" name="edit_role" data-ex-auto-submit aria-label="View grants for role">
                                    <option value="">New role</option>
                                    @foreach ($moduleRows as $roleOption)
                                        <option value="{{ $roleOption->id }}" @selected($editRole?->id === $roleOption->id)>{{ $roleOption->name }} · {{ $roleOption->tenant?->name ?: 'Platform' }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </form>
                    @endif
                    @if ($editRole)
                        <a class="access-inline-link" href="{{ $roleIndexUrl }}">New role</a>
                    @endif
                </div>
                    <button class="ui-button ui-button--icon" type="button" data-modal-close aria-label="Close role form"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button>
                </div>

                <form class="access-crud-form access-role-modal__form" method="POST" action="{{ $editRole ? route('super-admin.roles.update', ['id' => $editRole->id]) : route('super-admin.roles.store') }}">
                @csrf
                @if ($editRole)
                    @method('PATCH')
                @endif

                <div class="access-form-grid">
                    <label class="access-field">
                        <span>Role name</span>
                        <input type="text" name="name" maxlength="100" required value="{{ old('name', $editRole?->name) }}" placeholder="School finance manager">
                    </label>
                    @if (! $editRole)
                        <label class="access-field">
                            <span>Role key</span>
                            <input type="text" name="slug" maxlength="100" required value="{{ old('slug') }}" placeholder="school_finance_manager">
                            <small>Lowercase letters, numbers, hyphens and underscores.</small>
                        </label>
                        <label class="access-field">
                            <span>Scope</span>
                            <select name="tenant_id">
                                <option value="">Platform</option>
                                @foreach ($accessTenants as $tenant)
                                    <option value="{{ $tenant->id }}" @selected((string) old('tenant_id') === (string) $tenant->id)>{{ $tenant->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @else
                        <div class="access-field access-field--static">
                            <span>Role key</span>
                            <strong>{{ $editRole->slug }}</strong>
                            <small>{{ $editRole->tenant?->name ?: 'Platform scope' }}</small>
                        </div>
                    @endif
                </div>

                <label class="access-field">
                    <span>Description</span>
                    <textarea name="description" rows="3" maxlength="2000" placeholder="Describe what this role is responsible for.">{{ old('description', $editRole?->description) }}</textarea>
                </label>

                @if ($editRole?->slug === 'super_admin')
                    <div class="access-callout access-callout--info">
                        <strong>Full platform access</strong>
                        <span>The Super Admin role can access every platform area. Its permission grants cannot be reduced here.</span>
                    </div>
                @else
                    <fieldset class="access-permission-fieldset">
                        <legend>
                            Permission grants
                            @if ($editRole)
                                <span class="access-permission-fieldset__meta">{{ $editRole->permissions->count() }} of {{ $permissions->count() }} granted</span>
                            @endif
                        </legend>
                        <p>
                            @if ($editRole)
                                Showing grants for <strong>{{ $editRole->name }}</strong>. Select the actions this role can perform.
                            @else
                                Select the initial actions this new role can perform.
                            @endif
                        </p>
                        @forelse ($permissions->groupBy('module') as $moduleName => $items)
                            <div class="access-permission-group">
                                <div class="access-permission-group__heading">
                                    <strong>{{ str($moduleName)->headline() }}</strong>
                                    <span>{{ $items->count() }} permissions</span>
                                </div>
                                <div class="access-permission-grid">
                                    @foreach ($items as $permission)
                                        <label class="access-permission-option">
                                            <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked($editRole?->permissions->contains('id', $permission->id))>
                                            <span>
                                                <strong>{{ $permission->name }}</strong>
                                                <small>{{ $permission->description ?: 'No description provided.' }}</small>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <div class="listing-empty">
                                <strong>No permissions available</strong>
                                <span>Create permissions before assigning them to a role.</span>
                            </div>
                        @endforelse
                    </fieldset>
                @endif

                <div class="access-crud-form__footer">
                    <div class="access-crud-form__actions">
                        @if ($editRole)
                            <a class="ui-button ui-button--outline" href="{{ $roleIndexUrl }}">Cancel</a>
                        @endif
                        <button class="ui-button ui-button--primary" type="submit">{{ $editRole ? 'Save role' : 'Create role' }}</button>
                    </div>
                </div>
            </form>

                @if ($editRole && ! $editRole->is_system && $editRole->slug !== 'super_admin')
                    <div class="access-danger-zone">
                        <div>
                            <strong>Delete this role</strong>
                            <span>Users must be reassigned before this role can be removed.</span>
                        </div>
                        <form method="POST" action="{{ route('super-admin.roles.destroy', ['id' => $editRole->id]) }}" data-confirm="Delete {{ $editRole->name }}?">
                            @csrf
                            @method('DELETE')
                            <button class="ui-button ui-button--danger" type="submit">Delete role</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </section>

    @if ($editRole && $menuOptions->isNotEmpty())
        <section class="module-card access-crud-card access-navigation-card">
            <div class="access-crud-card__header">
                <div>
                    <p class="access-crud-card__eyebrow">Navigation access</p>
                    <h2>Sidebar menu for {{ $editRole->name }}</h2>
                    <p>Choose the menus available to {{ $editRole->name }}. Permissions still control whether each link is visible.</p>
                </div>
            </div>
            <div class="access-navigation-grid">
                @foreach (['nav' => 'Workspace sidebar', 'quick_actions' => 'Quick actions', 'platform_menu' => 'Platform Admin sidebar', 'vendor' => 'Vendor sidebar', 'marketplace' => 'Marketplace sidebar'] as $placement => $heading)
                    @php
                        $isWorkspaceRole = in_array($editRole->slug, array_column(config('edunexa.workspaces'), 'role'), true);
                        $isAllowedPlacement = ($placement === 'platform_menu' && $editRole->slug === 'super_admin')
                            || ($placement === 'vendor' && $editRole->slug === 'vendor')
                            || (in_array($placement, ['nav', 'quick_actions'], true) && $isWorkspaceRole);
                        $availableMenuOptions = $menuOptions->where('portal', in_array($placement, ['nav', 'quick_actions'], true) ? null : $placement);
                    @endphp
                    @if ($editRole->tenant_id === null && $isAllowedPlacement && $availableMenuOptions->isNotEmpty())
                        <form class="access-navigation-form" method="POST" action="{{ route('super-admin.roles.menus', ['id' => $editRole->id]) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="placement" value="{{ $placement }}">
                            <div class="access-navigation-form__heading">
                                <strong>{{ $heading }}</strong>
                                <span>{{ $availableMenuOptions->count() }} available</span>
                            </div>
                            <label class="access-field">
                                <span class="sr-only">{{ $heading }} for {{ $editRole->name }}</span>
                                <select name="items[]" multiple size="7">
                                    @foreach ($availableMenuOptions as $option)
                                        @php($optionParams = is_string($option->params) ? (json_decode($option->params, true) ?: []) : ($option->params ?? []))
                                        <option value="{{ $option->id }}" @selected($assignedMenus->get($placement, collect())->contains('menu_item_id', $option->id))>{{ $option->label }} · {{ $optionParams['module'] ?? $option->route }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <button class="ui-button ui-button--outline" type="submit">Save navigation</button>
                        </form>
                    @endif
                @endforeach
            </div>
        </section>
    @endif
@endif

@if ($showPermissions)
    <section class="access-permission-stack" aria-label="Permission management">
        <section class="module-card access-crud-card">
            <div class="access-crud-card__header">
                <div>
                    <p class="access-crud-card__eyebrow">Access catalogue</p>
                    <h2>Permission catalogue</h2>
                    <p>Maintain the individual actions that can be granted to roles.</p>
                </div>
                <div class="access-crud-card__header-actions access-crud-card__header-actions--pagination">
                    <button class="ui-button ui-button--outline" type="button" data-modal-open="permission-access-modal">New permission</button>
                    <x-ui.pagination :paginator="$permissionRows" :show-records="false" :show-first-last="false" />
                </div>
            </div>

            <div class="super-admin-table-wrap">
                <table class="data-table super-admin-table access-crud-table">
                    <thead>
                        <tr>
                            <th>Permission</th>
                            <th>Module</th>
                            <th>Action</th>
                            <th>Used by</th>
                            <th><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($permissionRows as $permission)
                            <tr>
                                <td>
                                    <strong>{{ $permission->name }}</strong>
                                    <small>{{ $permission->description ?: 'No description provided.' }}</small>
                                </td>
                                <td>{{ str($permission->module)->headline() }}</td>
                                <td><span class="access-code">{{ $permission->action }}</span></td>
                                <td>{{ number_format((int) $permission->roles_count) }} roles</td>
                                <td>
                                    <a class="access-row-action" href="{{ route('super-admin.module', ['module' => 'permissions', 'edit_permission' => $permission->id]) }}">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="listing-empty">
                                        <strong>No permissions configured</strong>
                                        <span>Create a permission to make it available for role assignments.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="ui-modal {{ $permissionModalOpen ? 'is-open' : '' }}" id="permission-access-modal" data-super-admin-modal aria-hidden="{{ $permissionModalOpen ? 'false' : 'true' }}">
            <div class="ui-modal__backdrop" data-modal-close></div>
            <div class="ui-modal__dialog access-permission-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="permission-access-title">
                <div class="ui-modal__header">
                <div>
                    <p class="eyebrow">{{ $editPermission ? 'Update access rule' : 'Create access rule' }}</p>
                    <h2 id="permission-access-title">{{ $editPermission ? 'Edit permission' : 'Create permission' }}</h2>
                    <p>{{ $editPermission ? 'Update the description without changing the stable key.' : 'Use a stable module.action key that can be reused across the platform.' }}</p>
                </div>
                    <button class="ui-button ui-button--icon" type="button" data-modal-close aria-label="Close permission form"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button>
                </div>

                <form class="access-crud-form access-permission-modal__form" method="POST" action="{{ $editPermission ? route('super-admin.permissions.update', ['id' => $editPermission->id]) : route('super-admin.permissions.store') }}">
                @csrf
                @if ($editPermission)
                    @method('PATCH')
                @endif
                <label class="access-field">
                    <span>Permission key</span>
                    <input type="text" name="name" value="{{ old('name', $editPermission?->name) }}" placeholder="students.export" maxlength="120" required @readonly($editPermission)>
                    <small>Format: module.action, for example marketplace.listings.manage.</small>
                </label>
                <label class="access-field">
                    <span>Description</span>
                    <textarea name="description" rows="4" maxlength="2000" placeholder="Describe what this permission allows.">{{ old('description', $editPermission?->description) }}</textarea>
                </label>
                <div class="access-crud-form__footer">
                    <div class="access-crud-form__actions">
                        @if ($editPermission)
                            <a class="ui-button ui-button--outline" href="{{ $permissionIndexUrl }}">Cancel</a>
                        @endif
                        <button class="ui-button ui-button--primary" type="submit">{{ $editPermission ? 'Save changes' : 'Create permission' }}</button>
                    </div>
                </div>
                </form>

                @if ($editPermission)
                    <div class="access-danger-zone">
                        <div>
                            <strong>Delete this permission</strong>
                            <span>Remove all assignments and endpoint mappings before deleting it.</span>
                        </div>
                        <form method="POST" action="{{ route('super-admin.permissions.destroy', ['id' => $editPermission->id]) }}" data-confirm="Delete {{ $editPermission->name }}?">
                            @csrf
                            @method('DELETE')
                            <button class="ui-button ui-button--danger" type="submit">Delete permission</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section class="module-card access-crud-card access-endpoint-card">
        <div class="access-crud-card__header">
            <div>
                <p class="access-crud-card__eyebrow">Policy mapping</p>
                <h2>Endpoint requirements</h2>
                <p>Connect protected application actions to the permissions required to execute them.</p>
            </div>
            <button class="ui-button ui-button--outline" type="button" data-modal-open="endpoint-requirements-modal">Manage requirements</button>
        </div>
        @if ($endpoint)
            <div class="access-endpoint-current">
                <span>Selected action</span>
                <strong>{{ $endpoint }}</strong>
                <span>{{ $endpointPermissions->count() }} required permissions</span>
            </div>
        @endif
    </section>

    <div class="ui-modal {{ $endpointModalOpen ? 'is-open' : '' }}" id="endpoint-requirements-modal" data-super-admin-modal aria-hidden="{{ $endpointModalOpen ? 'false' : 'true' }}">
        <div class="ui-modal__backdrop" data-modal-close></div>
        <div class="ui-modal__dialog ui-modal__dialog--wide access-endpoint-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="endpoint-requirements-title">
            <div class="ui-modal__header">
                <div>
                    <p class="access-crud-card__eyebrow">Policy mapping</p>
                    <h2 id="endpoint-requirements-title">Endpoint requirements</h2>
                    <p>Connect protected application actions to the permissions required to execute them.</p>
                </div>
                <button class="ui-button ui-button--icon" type="button" data-modal-close aria-label="Close endpoint requirements">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17" /></svg>
                </button>
            </div>
            <form class="access-endpoint-picker" method="GET" action="{{ $permissionIndexUrl }}">
                <label class="access-field">
                    <span>Protected action</span>
                    <select name="endpoint" required>
                        <option value="">Choose an action</option>
                        @foreach ($endpoints as $option)
                            <option value="{{ $option }}" @selected($endpoint === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="ui-button ui-button--outline" type="submit">Load requirements</button>
            </form>
            @if ($endpoint)
                <form class="access-endpoint-editor" method="POST" action="{{ route('super-admin.endpoint.update') }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="endpoint" value="{{ $endpoint }}">
                    <div class="access-endpoint-editor__heading">
                        <strong>{{ $endpoint }}</strong>
                        <span>Select one or more permissions.</span>
                    </div>
                    <select name="permissions[]" multiple required size="9" aria-label="Required permissions for {{ $endpoint }}">
                        @foreach ($permissions as $permission)
                            <option value="{{ $permission->id }}" @selected($endpointPermissions->contains($permission->id))>{{ $permission->name }}</option>
                        @endforeach
                    </select>
                    <button class="ui-button ui-button--primary" type="submit">Save requirements</button>
                </form>
            @endif
        </div>
    </div>
@endif
