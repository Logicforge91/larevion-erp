@extends('layouts.edunexa')

@section('title')
{{ $screenConfig['title'] }}
@endsection
@section('module-class')
erp-2026 school-admin-portal operations-module operations-module--{{ $module }}
@endsection
@section('content')
@php
    $rowSearchText = static fn (array $row): string => strtolower(implode(' ', array_map(
        static fn (mixed $value): string => (string) $value,
        \Illuminate\Support\Arr::flatten($row),
    )));
@endphp
@switch($module)
@case('settings')
<div id="main-content" class="content operations-content operations-content--settings">
    <div class="operations-page operations-settings-center" data-settings-center data-settings-screen="{{ $screen }}">
        <div class="operations-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><strong>Settings</strong></div>
        @if (session('status'))<div class="vendor-success-notice" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<x-ui.error-summary class="vendor-error-notice" />@endif
        <section class="operations-page-heading"><div><span class="operations-eyebrow"><svg class="icon icon-sm"><use href="#icon-settings"/></svg>School administration</span><h1>{{ $screen === 'profile' ? 'Settings' : $screenConfig['title'] }}</h1><p>Configure preferences, access controls, integrations and data policies for {{ $school->name }}.</p></div>@if($genericCrud)<a class="ui-button ui-button--primary" href="#create-workspace-record">Add record</a>@elseif($screen === 'branches')<a class="ui-button ui-button--primary" href="#create-school-branch">Add branch</a>@elseif($screen === 'users')<a class="ui-button ui-button--primary" href="#create-school-user">Add user</a>@else<button class="ui-button ui-button--primary" type="button" data-settings-save>Save changes</button>@endif</section>
        @if ($screen === 'profile')
            <section class="operations-settings-grid" aria-label="Settings sections">
                @foreach ($settingsSections as $section)
                    <a class="module-card operations-settings-card" href="{{ route('school-admin.operations.screen', ['module' => 'settings', 'screen' => $section['key']], false) }}">
                        <span class="operations-eyebrow">{{ $section['status'] }}</span>
                        <span>{{ $section['title'] }}</span>
                        <small>{{ $section['description'] }}</small>
                    </a>
                @endforeach
            </section>
        @endif
        <section class="operations-stat-grid" aria-label="Settings summary">@foreach ($stats as $stat)<article class="operations-stat-card"><div class="operations-stat-card__top"><span class="operations-stat-icon operations-stat-icon--{{ $stat['tone'] }}"><svg class="icon"><use href="#icon-{{ $stat['icon'] }}"/></svg></span><span class="operations-stat-live">Live</span></div><strong>{{ $stat['value'] }}</strong><span>{{ $stat['label'] }}</span><small>{{ $stat['hint'] }}</small></article>@endforeach</section>
        @if ($genericCrud)
            <section class="module-card operations-form-card" id="create-workspace-record">
    <div class="module-card__heading">
        <div>
            <span class="operations-eyebrow">Live school data</span>
            <h2>Add {{ strtolower($screenConfig['title']) }}</h2>
            <p>Save a school-scoped record here. It will be available to permitted staff across this workspace.</p>
        </div>
    </div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.workspace.records.store', ['module' => $module, 'screen' => $screen]) }}" data-operations-form data-unsaved-form>
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name or title</span><input name="name" value="{{ old('name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Reference or detail</span><input name="detail" value="{{ old('detail') }}" maxlength="255"></label>
            <label class="operations-field"><span>Owner or audience</span><input name="owner" value="{{ old('owner') }}" maxlength="180"></label>
            <label class="operations-field"><span>Effective date</span><input name="effective_date" type="date" value="{{ old('effective_date') }}"></label>
            <label class="operations-field"><span>Status</span><select name="status" required>@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected(old('status', 'draft') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Notes</span><textarea name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Records are stored against {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Save record</button></div>
    </form>
</section>

@endif

@if (in_array($screen, ['roles', 'permissions'], true))
    @if ($screen === 'roles')
        <section class="module-card operations-list-card">
            <div class="module-card__heading"><div><span class="operations-eyebrow">Access control</span><h2>Workspace roles</h2><p>Review the roles available to {{ $school->name }} and manage permissions for tenant-specific roles.</p></div>@if($canManageRoles)<a class="ui-button ui-button--primary" href="#create-school-role">Create role</a>@endif</div>
            @if($canManageRoles)
                <form class="operations-inline-form" id="create-school-role" method="POST" action="{{ route('school-admin.roles.store') }}">
                    @csrf
                    <label class="operations-field"><span>Role name</span><input name="name" maxlength="100" required></label>
                    <label class="operations-field operations-field--wide"><span>Description</span><input name="description" maxlength="1000"></label>
                    <button class="ui-button ui-button--primary" type="submit">Create role</button>
                </form>
            @endif
            <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Role</th><th>Scope</th><th>Permissions</th><th>Actions</th></tr></thead><tbody>
                @forelse($roles as $role)
                    <tr>
                        <td><strong>{{ $role->name }}</strong><small>{{ $role->description ?: 'Workspace access role' }}</small></td>
                        <td>{{ $role->tenant_id ? 'School workspace' : 'System default' }}</td>
                        <td>{{ $role->permissions->count() }} permissions</td>
                        <td>
                            @if($canManageRoles && $role->tenant_id)
                                <details class="operations-record-menu"><summary class="operations-row-button">Manage permissions</summary><form method="POST" action="{{ route('school-admin.roles.permissions', ['role' => $role->id]) }}" class="operations-record-edit">
                                    @csrf @method('PUT')
                                    @foreach($permissions as $permission)
                                        <label><input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked($role->permissions->contains('name', $permission->name))> {{ $permission->name }}</label>
                                    @endforeach
                                    <button class="ui-button ui-button--primary" type="submit">Save permissions</button>
                                </form></details>
                            @else
                                <span class="muted-text">View only</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="operations-empty"><strong>No workspace roles</strong><span>Create a tenant role to define custom access.</span></div></td></tr>
                @endforelse
            </tbody></table></div>
        </section>
    @elseif ($screen === 'branches')
        <section class="module-card operations-form-card" id="create-school-branch">
            <div class="module-card__heading"><div><h2>Add branch</h2><p>Create a branch for {{ $school->name }}.</p></div></div>
            <form class="operations-form" method="POST" action="{{ route('school-admin.branches.store') }}">
                @csrf
                <div class="operations-field-grid">
                    <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="150" required>@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="operations-field"><span>Code</span><input name="code" value="{{ old('code') }}" maxlength="30" required>@error('code')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="operations-field"><span>Phone</span><input name="phone" value="{{ old('phone') }}" maxlength="40">@error('phone')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="operations-field operations-field--wide"><span>Address</span><textarea name="address" rows="3" maxlength="2000">{{ old('address') }}</textarea>@error('address')<small class="field-error">{{ $message }}</small>@enderror</label>
                </div>
                <div class="operations-form-footer"><span>Branch code is stored in uppercase.</span><button class="ui-button ui-button--primary" type="submit">Create branch</button></div>
            </form>
        </section>

        <section class="module-card operations-list-card">
            <div class="module-card__heading"><div><h2>School branches</h2><p>{{ count($rows) }} branches on record.</p></div></div>
            <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Branch</th><th>Code</th><th>Address</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                @forelse($rows as $row)
                    <tr>
                        <td><strong>{{ $row['name'] }}</strong></td>
                        <td>{{ $row['detail'] }}</td>
                        <td>{{ $row['owner'] }}</td>
                        <td>{{ $row['phone'] ?: '—' }}</td>
                        <td><x-ui.badge :status="$row['status'] === 'Active' ? 'active' : 'inactive'">{{ $row['status'] }}</x-ui.badge></td>
                        <td class="operations-row-actions"><a class="operations-row-button" href="{{ route('school-admin.branches.show', ['branch' => $row['id']]) }}">View</a><form method="POST" action="{{ route('school-admin.branches.destroy', ['branch' => $row['id']]) }}" data-confirm="Delete {{ $row['name'] }}? This cannot be undone.">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="operations-empty"><strong>No branches yet</strong><span>Create the first branch above.</span></div></td></tr>
                @endforelse
            </tbody></table></div>
        </section>
    @else
        <section class="module-card operations-list-card">
            <div class="module-card__heading"><div><span class="operations-eyebrow">Access control</span><h2>Permission catalogue</h2><p>Permissions are defined centrally and assigned to roles by authorized school administrators.</p></div></div>
            <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Permission</th><th>Module</th><th>Action</th></tr></thead><tbody>
                @forelse($permissions as $permission)
                    <tr><td><strong>{{ $permission->name }}</strong></td><td>{{ ucfirst($permission->module) }}</td><td>{{ ucfirst($permission->action) }}</td></tr>
                @empty
                    <tr><td colspan="3"><div class="operations-empty"><strong>No permissions found</strong><span>The permission catalogue is empty.</span></div></td></tr>
                @endforelse
            </tbody></table></div>
        </section>
    @endif
    @elseif ($screen === 'branding')
        <section class="operations-form-layout operations-branding-layout" aria-label="School branding settings">
            <section class="module-card operations-form-card">
                <div class="module-card__heading">
                    <div>
                        <span class="operations-eyebrow">School identity</span>
                        <h2>Brand your school workspace</h2>
                        <p>These colours and the logo are used across the school workspace, portals, reports, and public school pages.</p>
                    </div>
                </div>
                <form class="operations-settings-form" method="POST" action="{{ route('school-admin.branding.update') }}" enctype="multipart/form-data" data-branding-form>
                    @csrf
                    <div class="operations-settings-field-grid">
                        <label class="operations-field">
                            <span>Primary colour</span>
                            <input type="color" name="primary_color" value="{{ old('primary_color', $branding?->primary_color ?? '#174B80') }}" data-branding-color="primary" aria-describedby="branding-primary-help">
                            <small id="branding-primary-help">Buttons, links, highlights, and focus accents.</small>
                        </label>
                        <label class="operations-field">
                            <span>Secondary colour</span>
                            <input type="color" name="secondary_color" value="{{ old('secondary_color', $branding?->secondary_color ?? '#0B7168') }}" data-branding-color="secondary" aria-describedby="branding-secondary-help">
                            <small id="branding-secondary-help">Supporting accents, charts, and status details.</small>
                        </label>
                        <label class="operations-field operations-field--wide">
                            <span>School logo</span>
                            <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" aria-describedby="branding-logo-help">
                            <small id="branding-logo-help">PNG, JPG, or WebP up to 2 MB. Use a square or horizontal transparent mark.</small>
                        </label>
                    </div>
                    @if ($branding?->logo_path)
                        <div class="operations-branding-current">
                            <img src="{{ asset($branding->logo_path) }}" alt="Current {{ $school->name }} logo" width="52" height="52" decoding="async">
                            <span>Current logo is active. Upload a new file to replace it.</span>
                        </div>
                    @endif
                    <div class="operations-form-footer">
                        <span>Dark mode keeps your school colours visible while adapting contrast for night use.</span>
                        <button class="ui-button ui-button--primary" type="submit">Save branding</button>
                    </div>
                </form>
            </section>

            <aside class="module-card operations-branding-preview" data-branding-preview aria-label="Branding preview">
                <div class="module-card__heading"><div><span class="operations-eyebrow">Live preview</span><h2>{{ $school->name }}</h2><p>Preview how your identity appears in the workspace.</p></div></div>
                <div class="operations-branding-preview__card">
                    <div class="operations-branding-preview__logo" data-branding-preview-logo>
                        @if ($branding?->logo_path)
                            <img src="{{ asset($branding->logo_path) }}" alt="" width="42" height="42" decoding="async">
                        @else
                            <span>{{ strtoupper(substr($school->name, 0, 1)) }}</span>
                        @endif
                    </div>
                    <div>
                        <strong data-branding-preview-name>{{ $school->name }}</strong>
                        <span>School workspace</span>
                    </div>
                </div>
                <div class="operations-branding-preview__swatches">
                    <span><i data-branding-swatch="primary"></i>Primary</span>
                    <span><i data-branding-swatch="secondary"></i>Secondary</span>
                </div>
                <div class="operations-branding-preview__actions">
                    <button class="ui-button ui-button--primary" type="button" tabindex="-1">Primary action</button>
                    <span class="ui-badge ui-badge--success">Active</span>
                </div>
            </aside>
        </section>
    @else
<section class="module-card operations-list-card" data-operations-list data-operations-import-url="{{ route('school-admin.workspace.records.import', ['module' => $module, 'screen' => $screen]) }}">
    <div class="operations-toolbar">
        <label class="operations-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search {{ strtolower($screenConfig['title']) }}" data-operations-search aria-label="Search {{ $screenConfig['title'] }}"><kbd>/</kbd></label>
        <div class="operations-toolbar-actions">
            <select data-operations-status aria-label="Filter by status"><option value="">All statuses</option>@foreach($recordStatuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
            <button class="ui-button ui-button--outline" type="button" data-operations-filter aria-expanded="false">Filters</button>
            <button class="ui-button ui-button--quiet" type="button" data-operations-reset hidden>Clear</button>
            <label class="ui-button ui-button--outline operations-upload"><svg class="icon icon-sm"><use href="#icon-upload"/></svg>Import CSV<input type="file" accept=".csv,.txt" data-operations-import></label>
            <button class="ui-button ui-button--outline" type="button" data-operations-export><svg class="icon icon-sm"><use href="#icon-download"/></svg>Export</button>
        </div>
    </div>
    <div class="operations-list-meta"><strong><span data-operations-count>{{ count($rows) }}</span> records</strong><span>Search, filters, export and bulk actions use this school's saved data.</span><span data-operations-selection>0 selected</span><button class="operations-text-button" type="button" data-operations-bulk disabled>Bulk actions</button></div>
    <form class="operations-bulk-form" method="POST" action="{{ route('school-admin.workspace.records.bulk', ['module' => $module, 'screen' => $screen]) }}" data-operations-bulk-form hidden>
        @csrf
        <label>Status action<select name="action" data-operations-bulk-action><option value="status">Set status</option><option value="delete">Delete selected</option></select></label>
        <label data-operations-bulk-status>New status<select name="status">@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected($value === 'active')>{{ $label }}</option>@endforeach</select></label>
        <div data-operations-bulk-ids></div>
        <button class="ui-button ui-button--primary" type="submit">Apply</button>
    </form>
    <div class="operations-table-wrap"><table class="data-table operations-table" data-operations-table><thead><tr><th><input type="checkbox" data-operations-select-all aria-label="Select all records"></th><th data-operations-column="name">Record</th><th data-operations-column="detail">Details</th><th data-operations-column="owner">Owner</th><th data-operations-column="effective_date">Effective date</th><th data-operations-column="updated">Updated</th><th data-operations-column="status">Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($rows as $row)
            <tr data-operations-row data-record-detail="{{ \Illuminate\Support\Js::from($row) }}" data-search="{{ $rowSearchText($row) }}" data-status="{{ $row['raw_status'] ?? strtolower(str_replace(' ', '_', $row['status'] ?? ''))}}">
                <td><input type="checkbox" value="{{ $row['id'] }}" data-operations-select aria-label="Select {{ $row['name'] }}"></td>
                <td data-operations-column="name"><strong>{{ $row['name'] }}</strong>@if(!empty($row['notes']))<small>{{ $row['notes'] }}</small>@endif</td>
                <td data-operations-column="detail">{{ $row['detail'] ?? '—' }}</td>
                <td data-operations-column="owner">{{ $row['owner'] ?? '—' }}</td>
                <td data-operations-column="effective_date">{{ $row['effective_date'] ?? '—' }}</td>
                <td data-operations-column="updated">{{ $row['updated'] }}</td>
                <td data-operations-column="status"><x-ui.badge :status="$row['raw_status'] ?? 'draft'">{{ $row['status'] }}</x-ui.badge></td>
                <td><button class="operations-row-button" type="button" data-operations-view>View</button> <details class="operations-record-menu"><summary class="operations-row-button">Manage</summary><form method="POST" action="{{ route('school-admin.workspace.records.update', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" class="operations-record-edit">@csrf @method('PATCH')<label>Name<input name="name" value="{{ $row['name'] }}" required maxlength="180"></label><label>Detail<input name="detail" value="{{ ($row['detail'] ?? '—') === '—' ? '' : $row['detail'] }}" maxlength="255"></label><label>Owner<input name="owner" value="{{ ($row['owner'] ?? '—') === '—' ? '' : $row['owner'] }}" maxlength="180"></label><label>Date<input name="effective_date" type="date" value="{{ $row['effective_date'] ?? '' }}"></label><label>Status<select name="status">@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected(($row['raw_status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label><label>Notes<textarea name="notes" rows="3" maxlength="5000">{{ $row['notes'] ?? '' }}</textarea></label><button class="ui-button ui-button--primary" type="submit">Save changes</button></form><form method="POST" action="{{ route('school-admin.workspace.records.destroy', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" data-confirm="Delete {{ $row['name'] }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete record</button></form></details></td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No {{ strtolower($screenConfig['title']) }} yet</strong><span>Create a record above or import a CSV to start using this workspace.</span></div></td></tr>
        @endforelse
    </tbody></table><div class="operations-empty" data-operations-empty @if(count($rows)) hidden @endif><strong>No records match these filters</strong><span>Try a different search or reset the filters.</span></div></div>
    <div class="operations-list-footer"><span>Showing <strong data-operations-footer-count>{{ count($rows) }}</strong> of {{ count($rows) }} records</span><div><label class="operations-page-size">Rows <select data-operations-page-size aria-label="Rows per page"><option>10</option><option>25</option><option>50</option><option>100</option></select></label><button class="operations-page-button" type="button" data-operations-prev disabled aria-label="Previous page">‹</button><button class="operations-page-button is-current" type="button" data-operations-page>1</button><button class="operations-page-button" type="button" data-operations-next disabled aria-label="Next page">›</button></div></div>
</section>

        @if ($screen === 'users')
            <section class="module-card operations-form-card" id="create-school-user">
    <div class="module-card__heading"><div><h2>Create staff login</h2><p>Each staff member gets an individual login scoped to {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.users.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Full name</span><input name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Email address</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Role</span><select name="role" required><option value="">Select a role</option>@foreach($staffRoles as $role => $label)<option value="{{ $role }}" @selected(old('role') === $role)>{{ $label }}</option>@endforeach</select>@error('role')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Initial password</span><input type="password" name="password" required autocomplete="new-password">@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Confirm password</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label>
        </div>
        <div class="operations-form-footer"><span>Use at least 10 characters with letters and numbers. Share the password securely.</span><button class="ui-button ui-button--primary" type="submit">Create login</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>School accounts</h2><p>Only accounts belonging to {{ $school->name }} are shown here.</p></div><span class="operations-report-count">{{ $rowsTotal }} users</span></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last sign-in</th><th>Status</th><th>Access</th></tr></thead><tbody>
        @forelse($rows as $row)
            <tr><td><a href="{{ route('school-admin.users.show', ['user' => $row['id']]) }}">{{ $row['name'] }}</a></td><td>{{ $row['detail'] }}</td><td>{{ $row['owner'] }}</td><td>{{ $row['updated'] }}</td><td>{{ $row['status'] }}</td><td>
                @if($row['can_disable'])
                    <form method="POST" action="{{ route('school-admin.users.status', ['user' => $row['id']]) }}" class="operations-row-actions">
                        @csrf @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $row['status'] === 'Disabled' ? 1 : 0 }}">
                        <button class="operations-row-button" type="submit">{{ $row['status'] === 'Disabled' ? 'Enable login' : 'Disable login' }}</button>
                    </form>
                @else
                    <span>Current account</span>
                @endif
                @if(($canAssignRoles ?? false) && isset($roles) && $roles->isNotEmpty())
                    <form method="POST" action="{{ route('school-admin.users.roles', ['user' => $row['id']]) }}" class="operations-row-actions">
                        @csrf @method('PUT')
                        <select name="roles[]" aria-label="Role for {{ $row['name'] }}">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" @selected(in_array((int) $role->id, $row['role_ids'] ?? [], true) || $role->slug === ($row['role_slug'] ?? null))>{{ $role->name }}</option>
                            @endforeach
                        </select>
                        <button class="operations-row-button" type="submit">Save role</button>
                    </form>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No staff logins yet</strong><span>Create individual accounts above. They can sign in with their own email and password.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    @if ($rows instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="operations-pagination">{{ $rows->links() }}</div>
    @endif
</section>

@endif

@endif

        @break
@case('academics')
@case('admissions')
@case('attendance')
@case('documents')
@case('examinations')
@case('finance')
@case('guardians')
@case('front-office')
@case('lms')
@case('communication')
@case('events')
@case('health')
@case('hostel')
@case('hr')
@case('inventory')
@case('library')
@case('payroll')
@case('certificates')
@case('id-cards')
@case('reports')
@case('help-desk')
@case('timetable')
@case('transport')
    @php
        $moduleConfig = \App\Support\OperationsRegistry::moduleConfig($module);
        $screenConfig = $moduleConfig['screens'][$screen] ?? ['title' => ucfirst($screen), 'kind' => 'list'];
        $genericCrud = !isset($moduleConfig['screens'][$screen]);
        $screenKind = $screenConfig['kind'] ?? 'list';
        $recordStatuses = $genericCrud ? ['draft' => 'Draft', 'active' => 'Active', 'archived' => 'Archived'] : [];
        $columns = $moduleConfig['columns'][$screen] ?? [['key' => 'name', 'label' => 'Record'], ['key' => 'detail', 'label' => 'Detail'], ['key' => 'owner', 'label' => 'Owner'], ['key' => 'effective_date', 'label' => 'Effective date'], ['key' => 'status', 'label' => 'Status']];
        $createActionRoutes = [
            'communication|announcements' => route('school-admin.communication.announcements.store', [], false),
            'communication|compose' => route('school-admin.communication.messages.store', [], false),
            'events|create-event' => route('school-admin.events.events.store', [], false),
            'front-office|visitors' => route('school-admin.front-office.visitor-passes.store', [], false),
            'health|student-profile' => route('school-admin.health.medical-records.store', [], false),
            'help-desk|tickets' => route('school-admin.help-desk.tickets.store', [], false),
            'help-desk|create-ticket' => route('school-admin.help-desk.tickets.store', [], false),
            'hostel|allocation' => route('school-admin.hostel.allocations.store', [], false),
            'hr|create-employee' => route('school-admin.users.store', [], false),
            'hr|designations' => route('school-admin.hr.designations.store', [], false),
            'inventory|items' => route('school-admin.inventory.items.store', [], false),
            'library|catalogue' => route('school-admin.library.books.store', [], false),
            'library|add-book' => route('school-admin.library.books.store', [], false),
            'library|issue' => route('school-admin.library.loans.issue', [], false),
            'payroll|salary-structure' => route('school-admin.payroll.structures.store', [], false),
        ];
        $createActionRoute = $createActionRoutes[$module.'|'.$screen] ?? null;
    @endphp
    @if ($genericCrud || $screenKind === 'list' || $screenKind === 'form' || $screenKind === 'detail' || $screenKind === 'workflow' || $screenKind === 'calendar')
        <div class="operations-wrapper">
        <div class="operations-header">
            <div>
                <span class="operations-eyebrow">{{ $moduleConfig['label'] }}</span>
                <h1>{{ $screenConfig['title'] }}</h1>
            </div>
            <div class="operations-header-actions">
            @if($genericCrud)<a class="ui-button ui-button--primary" href="#create-workspace-record">Add record</a>@elseif($createActionRoute)<a class="ui-button ui-button--primary" href="#create-specialized-record">Add record</a>@endif
            </div>
        </div>
        <div class="operations-content">
        @if ($module === 'certificates' || $module === 'id-cards')
            @php
                $certTemplates = $certTemplates ?? collect();
                $certStudents = $certStudents ?? collect();
                $certificates = $certificates ?? collect();
                $certificateTypes = $certificateTypes ?? ['character', 'transfer', 'completion'];
                $activeTemplates = $activeTemplates ?? $certTemplates->where('type', 'certificate')->where('status', 'active');
            @endphp
            @if ($module === 'certificates')
                @if ($screen === 'templates')
                    <section class="module-card operations-form-card" id="certificates-templates-form">
                        <div class="module-card__heading"><div><h2>Certificate template builder</h2><p>Templates define the layout and content for generated certificates.</p></div></div>
                        <form class="operations-form" method="POST" action="{{ route('school-admin.document-templates.store') }}">
                            @csrf
                            <input type="hidden" name="type" value="certificate">
                            <div class="operations-field-grid">
                                <label class="operations-field"><span>Code</span><input name="code" value="{{ old('code') }}" maxlength="80" placeholder="character-cert" required></label>
                                <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="150" required></label>
                                <label class="operations-field operations-field--wide"><span>Title</span><input name="content[title]" value="{{ old('content.title', 'Certificate of Achievement') }}" maxlength="180" required></label>
                                <label class="operations-field operations-field--wide"><span>Body</span><textarea name="content[body]" rows="3" maxlength="10000">{{ old('content.body') }}</textarea></label>
                                <label class="operations-field operations-field--wide"><span>Footer</span><input name="content[footer]" value="{{ old('content.footer') }}" maxlength="500"></label>
                            </div>
                            <div class="operations-form-footer"><span>Certificates use the standard document layout with school branding.</span><button class="ui-button ui-button--primary" type="submit">Create template</button></div>
                        </form>
                    </section>

                    <section class="module-card operations-list-card">
                        <div class="module-card__heading"><div><h2>Certificate templates</h2><p>{{ $certTemplates->where('type', 'certificate')->count() }} templates on record.</p></div></div>
                        <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Template</th><th>Status</th></tr></thead><tbody>
                            @forelse($certTemplates->where('type', 'certificate') as $template)
                                <tr>
                                    <td><strong>{{ $template->name }}</strong><small>{{ $template->code }} · v{{ $template->version }}</small></td>
                                    <td>{{ ucfirst($template->status) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2"><div class="operations-empty"><strong>No certificate templates</strong><span>Create one with the builder above; certificates also render with the standard layout.</span></div></td></tr>
                            @endforelse
                        </tbody></table></div>
                    </section>
                @endif
                @if ($screen === 'student-selection')
                    <section class="module-card operations-form-card" id="certificates-student-selection-form">
                        <div class="module-card__heading"><div><h2>Select students</h2><p>Choose students to generate certificates for.</p></div></div>
                        <form class="operations-form" method="POST" action="{{ route('school-admin.certificates.generate') }}">
                            @csrf
                            <div class="operations-field-grid">
                                @foreach($certStudents as $student)
                                    <label class="operations-field"><span><input type="checkbox" name="student_ids[]" value="{{ $student->id }}"> {{ $student->full_name }}</span><small>{{ $student->admission_number }} · {{ $student->class_name }} {{ $student->section }}</small></label>
                                @endforeach
                            </div>
                            <div class="operations-form-footer"><span>{{ $certStudents->count() }} students available.</span><button class="ui-button ui-button--primary" type="submit">Generate certificates</button></div>
                        </form>
                    </section>
                @endif
                @if ($screen === 'preview')
                    <section class="module-card operations-list-card">
                        <div class="module-card__heading"><div><h2>Certificate preview</h2><p>Recent certificate generations with download links.</p></div></div>
                        <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Certificate</th><th>Student</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                            @forelse($certificates as $certificate)
                                <tr>
                                    <td><strong>{{ $certificate->certificate_number }}</strong></td>
                                    <td>{{ $certificate->student?->full_name ?? '—' }}</td>
                                    <td>{{ ucfirst($certificate->status) }}</td>
                                    <td><a class="operations-row-button" href="{{ route('school-admin.certificates.download', ['id' => $certificate->id]) }}">Download</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="4"><div class="operations-empty"><strong>No certificates generated</strong><span>Generate certificates from the student selection screen.</span></div></td></tr>
                            @endforelse
                        </tbody></table></div>
                    </section>
                @endif
                @if ($screen === 'generation')
                    <section class="module-card operations-form-card" id="certificates-generation-form">
                        <div class="module-card__heading"><div><h2>Generate certificate</h2><p>PDF rendering runs in the background; the record appears below immediately as pending.</p></div></div>
                        <form class="operations-form" method="POST" action="{{ route('school-admin.certificates.generate') }}">
                            @csrf
                            <div class="operations-field-grid">
                                <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($certStudents as $student)<option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
                                <label class="operations-field"><span>Certificate type</span><select name="certificate_type">@foreach($certificateTypes as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach</select></label>
                                <label class="operations-field"><span>Template</span><select name="template_id"><option value="">Standard layout</option>@foreach($activeTemplates as $template)<option value="{{ $template->id }}">{{ $template->name }}</option>@endforeach</select></label>
                                <label class="operations-field"><span>Issued on</span><input type="date" name="issued_on" value="{{ now()->toDateString() }}"></label>
                            </div>
                            <div class="operations-form-footer"><span>Transfer certificates complete a student transfer; other types are standalone records.</span><button class="ui-button ui-button--primary" type="submit">Queue generation</button></div>
                        </form>
                    </section>

                    <section class="module-card operations-list-card">
                        <div class="module-card__heading"><div><h2>Recent generations</h2><p>{{ $certificates->count() }} certificates on record.</p></div></div>
                        <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Certificate</th><th>Generated by</th><th>Status</th></tr></thead><tbody>
                            @forelse($certificates as $certificate)
                                <tr>
                                    <td><strong>{{ $certificate->certificate_number }}</strong><small>{{ $certificate->student?->full_name ?? '—' }}</small></td>
                                    <td>{{ $certificate->generator?->name ?? '—' }}<small>{{ $certificate->created_at?->format('d M Y H:i') }}</small></td>
                                    <td>{{ ucfirst($certificate->status) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3"><div class="operations-empty"><strong>No generations yet</strong><span>Queue the first certificate using the form above.</span></div></td></tr>
                            @endforelse
                        </tbody></table></div>
                    </section>
                @endif

            @elseif ($module === 'id-cards')
                @php
                    $certTemplates = $certTemplates ?? collect();
                    $certStudents = $certStudents ?? collect();
                    $idCardTemplates = $certTemplates->where('type', 'id-card');
                @endphp
                @if ($screen === 'templates')
                    <section class="module-card operations-form-card" id="id-cards-templates-form">
                        <div class="module-card__heading"><div><h2>ID card template builder</h2><p>ID card templates share the document template store with type "id-card".</p></div></div>
                        <form class="operations-form" method="POST" action="{{ route('school-admin.document-templates.store') }}">
                            @csrf
                            <input type="hidden" name="type" value="id-card">
                            <div class="operations-field-grid">
                                <label class="operations-field"><span>Code</span><input name="code" value="{{ old('code') }}" maxlength="80" placeholder="student-id-card" required></label>
                                <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="150" required></label>
                                <label class="operations-field operations-field--wide"><span>Title</span><input name="content[title]" value="{{ old('content.title', 'Student ID Card') }}" maxlength="180" required></label>
                                <label class="operations-field operations-field--wide"><span>Body</span><textarea name="content[body]" rows="3" maxlength="10000">{{ old('content.body') }}</textarea></label>
                                <label class="operations-field operations-field--wide"><span>Footer</span><input name="content[footer]" value="{{ old('content.footer') }}" maxlength="500"></label>
                            </div>
                            <div class="operations-form-footer"><span>Cards render the student name, admission number and class on the school layout.</span><button class="ui-button ui-button--primary" type="submit">Create template</button></div>
                        </form>
                    </section>

                    <section class="module-card operations-list-card">
                        <div class="module-card__heading"><div><h2>ID card templates</h2><p>{{ $idCardTemplates->count() }} templates on record.</p></div></div>
                        <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Template</th><th>Status</th></tr></thead><tbody>
                            @forelse($idCardTemplates as $template)
                                <tr>
                                    <td><strong>{{ $template->name }}</strong><small>{{ $template->code }} · v{{ $template->version }}</small></td>
                                    <td>{{ ucfirst($template->status) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2"><div class="operations-empty"><strong>No ID card templates</strong><span>Create one with the builder above; cards also render with the standard layout.</span></div></td></tr>
                            @endforelse
                        </tbody></table></div>
                    </section>
                @endif
                @if ($screen === 'bulk-generation')
                    <section class="module-card operations-form-card" id="id-cards-bulk-generation-form">
                        <div class="module-card__heading"><div><h2>Bulk generation</h2><p>Select up to 200 students; a printable PDF preview opens when generation completes.</p></div></div>
                        <form class="operations-form" method="POST" action="{{ route('school-admin.id-cards.preview') }}">
                            @csrf
                            <div class="operations-field-grid">
                                @foreach($certStudents as $student)
                                    <label class="operations-field"><span><input type="checkbox" name="student_ids[]" value="{{ $student->id }}"> {{ $student->full_name }}</span><small>{{ $student->admission_number }} · {{ $student->class_name }} {{ $student->section }}</small></label>
                                @endforeach
                            </div>
                            <div class="operations-form-footer"><span>{{ $certStudents->count() }} students available.</span><button class="ui-button ui-button--primary" type="submit">Generate ID cards</button></div>
                        </form>
                    </section>
                @endif
                @if ($screen === 'printing')
                    <section class="module-card operations-form-card" id="id-cards-printing-form">
                        <div class="module-card__heading"><div><h2>Printing</h2><p>Generate a fresh PDF preview for the selected students, then print from the preview.</p></div></div>
                        <form class="operations-form" method="POST" action="{{ route('school-admin.id-cards.preview') }}">
                            @csrf
                            <div class="operations-field-grid">
                                @foreach($certStudents as $student)
                                    <label class="operations-field"><span><input type="checkbox" name="student_ids[]" value="{{ $student->id }}"> {{ $student->full_name }}</span><small>{{ $student->admission_number }} · {{ $student->class_name }} {{ $student->section }}</small></label>
                                @endforeach
                            </div>
                            <div class="operations-form-footer"><span>Previews are access-logged and expire with the generated file.</span><button class="ui-button ui-button--primary" type="submit">Open print preview</button></div>
                        </form>
                    </section>
                @endif

            @endif

        @elseif ($genericCrud)
            <section class="module-card operations-form-card" id="create-workspace-record">
    <div class="module-card__heading">
        <div>
            <span class="operations-eyebrow">Live school data</span>
            <h2>Add {{ strtolower($screenConfig['title']) }}</h2>
            <p>Save a school-scoped record here. It will be available to permitted staff across this workspace.</p>
        </div>
    </div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.workspace.records.store', ['module' => $module, 'screen' => $screen]) }}" data-operations-form data-unsaved-form>
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name or title</span><input name="name" value="{{ old('name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Reference or detail</span><input name="detail" value="{{ old('detail') }}" maxlength="255"></label>
            <label class="operations-field"><span>Owner or audience</span><input name="owner" value="{{ old('owner') }}" maxlength="180"></label>
            <label class="operations-field"><span>Effective date</span><input name="effective_date" type="date" value="{{ old('effective_date') }}"></label>
            <label class="operations-field"><span>Status</span><select name="status" required>@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected(old('status', 'draft') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Notes</span><textarea name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Records are stored against {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Save record</button></div>
    </form>
</section>

<section class="module-card operations-list-card" data-operations-list data-operations-import-url="{{ route('school-admin.workspace.records.import', ['module' => $module, 'screen' => $screen]) }}">
    <div class="operations-toolbar">
        <label class="operations-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search {{ strtolower($screenConfig['title']) }}" data-operations-search aria-label="Search {{ $screenConfig['title'] }}"><kbd>/</kbd></label>
        <div class="operations-toolbar-actions">
            <select data-operations-status aria-label="Filter by status"><option value="">All statuses</option>@foreach($recordStatuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
            <button class="ui-button ui-button--outline" type="button" data-operations-filter aria-expanded="false">Filters</button>
            <button class="ui-button ui-button--quiet" type="button" data-operations-reset hidden>Clear</button>
            <label class="ui-button ui-button--outline operations-upload"><svg class="icon icon-sm"><use href="#icon-upload"/></svg>Import CSV<input type="file" accept=".csv,.txt" data-operations-import></label>
            <button class="ui-button ui-button--outline" type="button" data-operations-export><svg class="icon icon-sm"><use href="#icon-download"/></svg>Export</button>
        </div>
    </div>
    <div class="operations-list-meta"><strong><span data-operations-count>{{ count($rows) }}</span> records</strong><span>Search, filters, export and bulk actions use this school's saved data.</span><span data-operations-selection>0 selected</span><button class="operations-text-button" type="button" data-operations-bulk disabled>Bulk actions</button></div>
    <form class="operations-bulk-form" method="POST" action="{{ route('school-admin.workspace.records.bulk', ['module' => $module, 'screen' => $screen]) }}" data-operations-bulk-form hidden>
        @csrf
        <label>Status action<select name="action" data-operations-bulk-action><option value="status">Set status</option><option value="delete">Delete selected</option></select></label>
        <label data-operations-bulk-status>New status<select name="status">@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected($value === 'active')>{{ $label }}</option>@endforeach</select></label>
        <div data-operations-bulk-ids></div>
        <button class="ui-button ui-button--primary" type="submit">Apply</button>
    </form>
    <div class="operations-table-wrap"><table class="data-table operations-table" data-operations-table><thead><tr><th><input type="checkbox" data-operations-select-all aria-label="Select all records"></th><th data-operations-column="name">Record</th><th data-operations-column="detail">Details</th><th data-operations-column="owner">Owner</th><th data-operations-column="effective_date">Effective date</th><th data-operations-column="updated">Updated</th><th data-operations-column="status">Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($rows as $row)
            <tr data-operations-row data-record-detail="{{ \Illuminate\Support\Js::from($row) }}" data-search="{{ $rowSearchText($row) }}" data-status="{{ $row['raw_status'] ?? strtolower(str_replace(' ', '_', $row['status'] ?? ''))}}">
                <td><input type="checkbox" value="{{ $row['id'] }}" data-operations-select aria-label="Select {{ $row['name'] }}"></td>
                <td data-operations-column="name"><strong>{{ $row['name'] }}</strong>@if(!empty($row['notes']))<small>{{ $row['notes'] }}</small>@endif</td>
                <td data-operations-column="detail">{{ $row['detail'] ?? '—' }}</td>
                <td data-operations-column="owner">{{ $row['owner'] ?? '—' }}</td>
                <td data-operations-column="effective_date">{{ $row['effective_date'] ?? '—' }}</td>
                <td data-operations-column="updated">{{ $row['updated'] }}</td>
                <td data-operations-column="status"><x-ui.badge :status="$row['raw_status'] ?? 'draft'">{{ $row['status'] }}</x-ui.badge></td>
                <td><button class="operations-row-button" type="button" data-operations-view>View</button> <details class="operations-record-menu"><summary class="operations-row-button">Manage</summary><form method="POST" action="{{ route('school-admin.workspace.records.update', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" class="operations-record-edit">@csrf @method('PATCH')<label>Name<input name="name" value="{{ $row['name'] }}" required maxlength="180"></label><label>Detail<input name="detail" value="{{ ($row['detail'] ?? '—') === '—' ? '' : $row['detail'] }}" maxlength="255"></label><label>Owner<input name="owner" value="{{ ($row['owner'] ?? '—') === '—' ? '' : $row['owner'] }}" maxlength="180"></label><label>Date<input name="effective_date" type="date" value="{{ $row['effective_date'] ?? '' }}"></label><label>Status<select name="status">@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected(($row['raw_status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label><label>Notes<textarea name="notes" rows="3" maxlength="5000">{{ $row['notes'] ?? '' }}</textarea></label><button class="ui-button ui-button--primary" type="submit">Save changes</button></form><form method="POST" action="{{ route('school-admin.workspace.records.destroy', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" data-confirm="Delete {{ $row['name'] }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete record</button></form></details></td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No {{ strtolower($screenConfig['title']) }} yet</strong><span>Create a record above or import a CSV to start using this workspace.</span></div></td></tr>
        @endforelse
    </tbody></table><div class="operations-empty" data-operations-empty @if(count($rows)) hidden @endif><strong>No records match these filters</strong><span>Try a different search or reset the filters.</span></div></div>
    <div class="operations-list-footer"><span>Showing <strong data-operations-footer-count>{{ count($rows) }}</strong> of {{ count($rows) }} records</span><div><label class="operations-page-size">Rows <select data-operations-page-size aria-label="Rows per page"><option>10</option><option>25</option><option>50</option><option>100</option></select></label><button class="operations-page-button" type="button" data-operations-prev disabled aria-label="Previous page">‹</button><button class="operations-page-button is-current" type="button" data-operations-page>1</button><button class="operations-page-button" type="button" data-operations-next disabled aria-label="Next page">›</button></div></div>
</section>

        @elseif ($screenKind === 'form')
            @if ($createActionRoute)
                <section class="module-card operations-form-card" id="create-specialized-record">
                    <div class="module-card__heading"><div><span class="operations-eyebrow">Live school data</span><h2>{{ $screenConfig['title'] }}</h2><p>Save this record directly to {{ $school->name }}.</p></div></div>
                    <form class="operations-form" method="POST" action="{{ $createActionRoute }}" data-unsaved-form>
                        @csrf
                        @if ($module === 'events' && $screen === 'create-event')
                            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="180" required></label>
                            <label class="operations-field"><span>Event date</span><input name="event_date" type="date" value="{{ old('event_date') }}" required></label>
                            <label class="operations-field"><span>Starts at</span><input name="starts_at" type="datetime-local" value="{{ old('starts_at') }}"></label>
                            <label class="operations-field"><span>Ends at</span><input name="ends_at" type="datetime-local" value="{{ old('ends_at') }}"></label>
                            <label class="operations-field"><span>Location</span><input name="location" value="{{ old('location') }}" maxlength="180"></label>
                            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3" maxlength="10000">{{ old('description') }}</textarea></label>
                        @elseif ($module === 'communication' && $screen === 'compose')
                            <input type="hidden" name="intent" value="draft">
                            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180" required></label>
                            <label class="operations-field"><span>Channel</span><select name="channel"><option value="in_app">In-app</option><option value="email">Email</option><option value="sms">SMS</option><option value="whatsapp">WhatsApp</option></select></label>
                            <label class="operations-field"><span>Audience</span><select name="audience"><option value="all">Everyone</option><option value="students">Students</option><option value="parents">Parents</option><option value="staff">Staff</option></select></label>
                            <label class="operations-field operations-field--wide"><span>Message</span><textarea name="body" rows="6" maxlength="10000" required>{{ old('body') }}</textarea></label>
                        @elseif ($module === 'help-desk' && $screen === 'create-ticket')
                            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180" required></label>
                            <label class="operations-field"><span>Priority</span><select name="priority"><option value="normal">Normal</option><option value="low">Low</option><option value="high">High</option><option value="urgent">Urgent</option></select></label>
                            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="6" maxlength="10000" required>{{ old('description') }}</textarea></label>
                        @elseif ($module === 'hostel' && $screen === 'allocation')
                            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select a student</option>@foreach(($hostelStudents ?? collect()) as $student)<option value="{{ $student->id }}">{{ $student->full_name }}</option>@endforeach</select></label>
                            <label class="operations-field"><span>Room</span><select name="hostel_room_id" required><option value="">Select a room</option>@foreach(($hostelRooms ?? collect()) as $room)<option value="{{ $room->id }}">{{ $room->hostel?->name }} · {{ $room->room_number }}</option>@endforeach</select></label>
                            <label class="operations-field"><span>Bed label</span><input name="bed_label" maxlength="40"></label>
                            <label class="operations-field"><span>Allocated on</span><input name="allocated_on" type="date" value="{{ old('allocated_on', now()->toDateString()) }}"></label>
                            <label class="operations-field operations-field--wide"><span>Notes</span><textarea name="notes" rows="3" maxlength="255"></textarea></label>
                        @elseif ($module === 'hr' && $screen === 'create-employee')
                            <input type="hidden" name="role" value="teacher"><input type="hidden" name="return_to" value="hr">
                            <label class="operations-field"><span>Full name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
                            <label class="operations-field"><span>Email address</span><input name="email" type="email" value="{{ old('email') }}" required></label>
                            <label class="operations-field"><span>Initial password</span><input name="password" type="password" required></label>
                            <label class="operations-field"><span>Confirm password</span><input name="password_confirmation" type="password" required></label>
                            <p class="operations-form-footer">New employees are created as teacher accounts. Use Settings → Users to assign another staff role.</p>
                        @elseif ($module === 'library' && $screen === 'add-book')
                            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="255" required></label>
                            <label class="operations-field"><span>Author</span><input name="author" value="{{ old('author') }}" maxlength="255"></label>
                            <label class="operations-field"><span>ISBN</span><input name="isbn" value="{{ old('isbn') }}" maxlength="20"></label>
                            <label class="operations-field"><span>Category</span><input name="category" value="{{ old('category') }}" maxlength="120"></label>
                            <label class="operations-field"><span>Shelf location</span><input name="shelf_location" value="{{ old('shelf_location') }}" maxlength="120"></label>
                            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3">{{ old('description') }}</textarea></label>
                        @elseif ($module === 'library' && $screen === 'issue')
                            <label class="operations-field"><span>Book copy</span><select name="book_copy_id" required><option value="">Select an available copy</option>@foreach(($libraryCopies ?? collect())->where('status', 'available') as $copy)<option value="{{ $copy->id }}">{{ $copy->book?->title }} · {{ $copy->accession_number }}</option>@endforeach</select></label>
                            <label class="operations-field"><span>Borrower</span><select name="borrower" required><option value="">Select a borrower</option>@foreach(($libraryBorrowers ?? []) as $borrower)<option value="{{ $borrower['value'] }}">{{ $borrower['label'] }}</option>@endforeach</select></label>
                            <label class="operations-field"><span>Due date</span><input name="due_at" type="date" value="{{ old('due_at') }}"></label>
                            <label class="operations-field operations-field--wide"><span>Notes</span><textarea name="notes" rows="3" maxlength="255"></textarea></label>
                        @else
                            <div class="operations-empty"><strong>This screen is read-only</strong><span>No write endpoint is registered for this workflow yet.</span></div>
                        @endif
                        @if ($module !== 'reports' || $screen !== 'filters')<div class="operations-form-footer"><span>Changes are saved to the current school workspace.</span><button class="ui-button ui-button--primary" type="submit">Save {{ strtolower($screenConfig['title']) }}</button></div>@endif
                    </form>
                </section>
            @else
                <section class="module-card operations-empty"><strong>This screen is read-only</strong><span>No write endpoint is registered for this workflow yet.</span></section>
            @endif

        @elseif ($screenKind === 'detail')
            <section class="operations-detail-layout"><article class="module-card operations-detail-card"><div class="operations-profile-header"><span class="operations-profile-avatar">{{ strtoupper(substr($screenConfig['title'], 0, 2)) }}</span><div><span class="operations-eyebrow">{{ $moduleConfig['label'] }} record</span><h2>{{ $detailBlocks[0]['value'] }}</h2><p>Permission-aware profile and activity overview.</p></div></div><div class="operations-detail-grid">@foreach ($detailBlocks as $block)<div><span>{{ $block['label'] }}</span><strong>{{ $block['value'] }}</strong></div>@endforeach</div>@if(count($rows))<div class="operations-detail-records">@foreach($rows as $row)<article class="operations-detail-record"><div><strong>{{ $row['name'] }}</strong><span>{{ $row['detail'] }}</span></div><span>{{ $row['owner'] }}</span><small>{{ $row['status'] }}</small></article>@endforeach</div>@endif</article><article class="module-card operations-activity-card"><div class="module-card__heading"><h2>Activity history</h2></div><div class="operations-empty"><strong>No activity records</strong><span>Authorized changes will appear here.</span></div>@if($createActionRoute)<form class="operations-inline-form" method="POST" action="{{ $createActionRoute }}">@csrf<label class="operations-field"><span>Student</span><select name="student_id" required>@foreach(($healthStudents ?? collect()) as $student)<option value="{{ $student->id }}">{{ $student->full_name }}</option>@endforeach</select></label><label class="operations-field"><span>Conditions</span><textarea name="conditions" rows="2"></textarea></label><button class="ui-button ui-button--primary" type="submit">Save medical record</button></form>@endif</article></section>
        @elseif ($screenKind === 'calendar')
            <section class="module-card operations-workflow-card"><div class="module-card__heading"><div><h2>{{ $screenConfig['title'] }}</h2><p>Upcoming school events, holidays, and closures.</p></div></div>@if (count($rows))<div class="operations-calendar-list">@foreach ($rows as $row)<article class="operations-calendar-item"><div><strong>{{ $row['name'] }}</strong><span>{{ $row['detail'] }}</span></div><span>{{ $row['owner'] }}</span></article>@endforeach</div>@else<div class="operations-empty"><strong>No calendar records available</strong><span>There are no upcoming events, holidays, or closures for this school.</span></div>@endif</section>
        @elseif ($screenKind === 'workflow')
            <section class="module-card operations-workflow-card"><div class="module-card__heading"><div><h2>{{ $screenConfig['title'] }} workflow</h2><p>Workflow records are loaded from the school database.</p></div></div>@if(count($rows))<div class="operations-workflow-list">@foreach($rows as $row)<article class="operations-workflow-item"><div><strong>{{ $row['name'] }}</strong><span>{{ $row['detail'] }}</span></div><span>{{ $row['owner'] }}</span><small>{{ $row['status'] }}</small></article>@endforeach</div>@else<div class="operations-empty"><strong>No records available</strong><span>There is no live data for this screen yet.</span></div>@endif</section>
        @elseif ($module === 'settings' && $screen === 'users')
            <section class="module-card operations-form-card" id="create-school-user">
    <div class="module-card__heading"><div><h2>Create staff login</h2><p>Each staff member gets an individual login scoped to {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.users.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Full name</span><input name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Email address</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Role</span><select name="role" required><option value="">Select a role</option>@foreach($staffRoles as $role => $label)<option value="{{ $role }}" @selected(old('role') === $role)>{{ $label }}</option>@endforeach</select>@error('role')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Initial password</span><input type="password" name="password" required autocomplete="new-password">@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Confirm password</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label>
        </div>
        <div class="operations-form-footer"><span>Use at least 10 characters with letters and numbers. Share the password securely.</span><button class="ui-button ui-button--primary" type="submit">Create login</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>School accounts</h2><p>Only accounts belonging to {{ $school->name }} are shown here.</p></div><span class="operations-report-count">{{ $rowsTotal }} users</span></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last sign-in</th><th>Status</th><th>Access</th></tr></thead><tbody>
        @forelse($rows as $row)
            <tr><td>{{ $row['name'] }}</td><td>{{ $row['detail'] }}</td><td>{{ $row['owner'] }}</td><td>{{ $row['updated'] }}</td><td>{{ $row['status'] }}</td><td>
                @if($row['can_disable'])
                    <form method="POST" action="{{ route('school-admin.users.status', ['user' => $row['id']]) }}" class="operations-row-actions">
                        @csrf @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $row['status'] === 'Disabled' ? 1 : 0 }}">
                        <button class="operations-row-button" type="submit">{{ $row['status'] === 'Disabled' ? 'Enable login' : 'Disable login' }}</button>
                    </form>
                @else
                    <span>Current account</span>
                @endif
                @if(($canAssignRoles ?? false) && isset($roles) && $roles->isNotEmpty())
                    <form method="POST" action="{{ route('school-admin.users.roles', ['user' => $row['id']]) }}" class="operations-row-actions">
                        @csrf @method('PUT')
                        <select name="roles[]" aria-label="Role for {{ $row['name'] }}">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" @selected(in_array((int) $role->id, $row['role_ids'] ?? [], true) || $role->slug === ($row['role_slug'] ?? null))>{{ $role->name }}</option>
                            @endforeach
                        </select>
                        <button class="operations-row-button" type="submit">Save role</button>
                    </form>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No staff logins yet</strong><span>Create individual accounts above. They can sign in with their own email and password.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    @if ($rows instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="operations-pagination">{{ $rows->links() }}</div>
    @endif
</section>

        @else
            <section class="module-card operations-list-card" data-operations-list>
                <div class="operations-toolbar"><label class="operations-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search {{ strtolower($screenConfig['title']) }}" data-operations-search aria-label="Search {{ $screenConfig['title'] }}"><kbd>/</kbd></label><div class="operations-toolbar-actions"><select data-operations-status aria-label="Filter by status"><option value="">All statuses</option>@foreach($rowStatusOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select><button class="ui-button ui-button--outline" type="button" data-operations-filter aria-expanded="false">Filters</button><button class="ui-button ui-button--quiet" type="button" data-operations-reset hidden>Clear</button><button class="ui-button ui-button--outline" type="button" data-operations-export><svg class="icon icon-sm"><use href="#icon-download"/></svg>Export</button><button class="ui-button ui-button--outline" type="button" data-operations-columns aria-expanded="false"><svg class="icon icon-sm"><use href="#icon-settings"/></svg>Columns</button></div></div>
                @if ($module === 'transport' && $screen === 'vehicles')
                    <form class="operations-inline-form" method="POST" action="{{ route('school-admin.transport.vehicles.store') }}">
                        @csrf
                        <label class="operations-field"><span>Registration number</span><input name="registration_number" maxlength="30" required></label>
                        <button class="ui-button ui-button--primary" type="submit">Add vehicle</button>
                    </form>
                @endif
                @if($createActionRoute)
                    <form class="operations-inline-form" method="POST" action="{{ $createActionRoute }}">
                        @csrf
                        @if($module === 'communication' && $screen === 'announcements')
                            <label class="operations-field"><span>Announcement title</span><input name="title" required maxlength="180"></label>
                            <label class="operations-field operations-field--wide"><span>Message</span><textarea name="body" rows="2" required maxlength="10000"></textarea></label>
                        @elseif($module === 'events')
                            <label class="operations-field"><span>Event title</span><input name="title" required maxlength="180"></label>
                            <label class="operations-field"><span>Event date</span><input name="event_date" type="date" required></label>
                        @elseif($module === 'front-office')
                            <label class="operations-field"><span>Visitor name</span><input name="visitor_name" required maxlength="120"></label>
                        @elseif($module === 'help-desk')
                            <label class="operations-field"><span>Subject</span><input name="subject" required maxlength="180"></label>
                            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="2" required maxlength="10000"></textarea></label>
                        @elseif($module === 'hr')
                            <label class="operations-field"><span>Designation name</span><input name="name" required maxlength="120"></label>
                        @elseif($module === 'inventory')
                            <label class="operations-field"><span>SKU</span><input name="sku" required maxlength="80"></label>
                            <label class="operations-field"><span>Item name</span><input name="name" required maxlength="180"></label>
                        @elseif($module === 'library')
                            <label class="operations-field"><span>Book title</span><input name="title" required maxlength="255"></label>
                        @elseif($module === 'payroll')
                            <label class="operations-field"><span>Employee</span><select name="user_id" required>@foreach(($payrollEmployees ?? collect()) as $employee)<option value="{{ $employee->id }}">{{ $employee->name }}</option>@endforeach</select></label>
                            <label class="operations-field"><span>Basic salary</span><input name="basic_salary" type="number" min="0" step="0.01" required></label>
                            <label class="operations-field"><span>Effective from</span><input name="effective_from" type="date" required></label>
                        @endif
                        <button class="ui-button ui-button--primary" type="submit">Create</button>
                    </form>
                @endif
                <div class="operations-list-meta"><strong><span data-operations-count>{{ $rowsTotal }}</span> records</strong>@if($module === 'reports' && $screen === 'student-reports')<span>{{ $rowsTotal }} reports match</span>@elseif($module === 'library' && $screen === 'catalogue')<span>{{ $rowsTotal }} titles</span>@else<span>Live school data · filters and exports respect this view</span>@endif<span data-operations-selection>0 selected</span></div>
                <div class="operations-table-wrap"><table class="data-table operations-table" data-operations-table><thead><tr><th><input type="checkbox" data-operations-select-all aria-label="Select all records"></th>@foreach ($columns as $column)<th data-operations-column="{{ $column['key'] }}">{{ $column['label'] }}</th>@endforeach<th>Actions</th></tr></thead><tbody>@forelse ($rows as $row)<tr data-operations-row data-record-detail="{{ \Illuminate\Support\Js::from($row) }}" data-search="{{ $rowSearchText($row) }}" data-status="{{ strtolower($row['status'] ?? '') }}"><td><input type="checkbox" data-operations-select aria-label="Select record"></td>@foreach ($columns as $column)<td data-operations-column="{{ $column['key'] }}">{{ $row[$column['key']] ?? '—' }}</td>@endforeach<td>@if($module === 'communication' && $screen === 'announcements' && !empty($row['id']))<form method="POST" action="{{ route('school-admin.communication.announcements.archive', ['announcement' => $row['id']]) }}" class="operations-row-actions" data-confirm="Archive this announcement?">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Archive</button></form>@elseif($module === 'hr' && $screen === 'employee-list' && !empty($row['id']))@if($row['can_disable'] ?? false)<form method="POST" action="{{ route('school-admin.users.status', ['user' => $row['id']]) }}" class="operations-row-actions">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $row['status'] === 'Disabled' ? 1 : 0 }}"><button class="operations-row-button" type="submit">{{ $row['status'] === 'Disabled' ? 'Enable login' : 'Disable login' }}</button></form>@else<span class="operations-row-button">Current account</span>@endif @else<div class="operations-row-actions"><button class="operations-row-button" type="button" data-operations-view>View</button></div>@endif</td></tr> @empty <tr><td colspan="{{ count($columns) + 2 }}">No records found.</td></tr> @endforelse</tbody></table><div class="operations-empty" data-operations-empty @if(count($rows)) hidden @endif><strong>No records found</strong><span>Live records will appear here after data is added.</span></div></div>
                <div class="operations-list-footer"><span>Showing <strong data-operations-footer-count>{{ count($rows) }}</strong> of {{ $rowsTotal }} records</span><div><label class="operations-page-size">Rows <select data-operations-page-size aria-label="Rows per page"><option>10</option><option>25</option><option>50</option><option>100</option></select></label><button class="operations-page-button" type="button" data-operations-prev disabled aria-label="Previous page">‹</button><button class="operations-page-button is-current" type="button" data-operations-page>1</button><button class="operations-page-button" type="button" data-operations-next disabled aria-label="Next page">›</button></div></div>
                @if ($rows instanceof \Illuminate\Contracts\Pagination\Paginator)
                    <div class="operations-pagination">{{ $rows->withQueryString()->links() }}</div>
                @endif
            </section>
        @endif
    @endif
    </div>
</div>
@endswitch

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const forms = document.querySelectorAll('[data-unsaved-form]');
        forms.forEach(function (form) {
            let dirty = false;
            const inputs = form.querySelectorAll('input, select, textarea');
            inputs.forEach(function (input) {
                input.addEventListener('input', function () {
                    dirty = true;
                });
                input.addEventListener('change', function () {
                    dirty = true;
                });
            });
            form.addEventListener('submit', function () {
                dirty = false;
            });
            window.addEventListener('beforeunload', function (e) {
                if (dirty) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        });
    });
</script>
@endpush

<dialog>
<div>
    <span class="rd-dialog__eyebrow" data-record-eyebrow>Record</span>
    <h2 id="operations-record-dialog-title" data-record-title>Record details</h2>
</div>
<button type="button" class="rd-dialog__close" data-record-close aria-label="Close record details"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
</div>
<dl class="rd-detail-rows" data-record-rows></dl>
<div class="rd-dialog__actions">
    <button type="button" class="ui-button ui-button--outline" data-record-close>Close</button>
</div>
</dialog>

@endsection
