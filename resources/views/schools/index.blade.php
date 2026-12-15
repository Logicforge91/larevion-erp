@extends('layouts.edunexa')

@section('title', 'Schools & branches')

@section('module-class', 'management-page super-admin-portal schools-directory-page')

@section('topbar')
    @include('super-admin.partials.header')
@endsection

@push('vite')
    @vite('resources/js/super-admin.js')
@endpush

@section('content')
        @php
            $createSchoolErrors = $errors->getBag('createSchool');
            $retryCreateSchool = $createSchoolErrors->any();
            $showCreateForm = request()->query('create') === '1' || $retryCreateSchool;
            $createSchoolValue = function (string $field, ?string $default = null) use ($retryCreateSchool): ?string {
                $value = $retryCreateSchool ? old($field) : $default;

                return is_string($value) ? $value : $default;
            };
        @endphp
<div class="main-panel">
            <div class="management-content" id="main-content" tabindex="-1">
                <x-ui.breadcrumb :items="['Workspace' => \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser(), 'Schools & branches' => null]" />

                @include('super-admin.partials.feedback')

                <x-ui.page-header
                    id="schools-directory-title"
                    title="Schools & branches"
                    description="Manage school records, branches, and subscription access."
                    help="Use search and the advanced filters to narrow the directory. Saved views can be stored from any filter bar and are kept on this device. Select a school row to open its profile, branches and subscription."
                >
                    <x-slot name="actions">
                        <x-ui.button icon="plus" data-open-create>Add school</x-ui.button>
                    </x-slot>
                </x-ui.page-header>

                <section class="listing-shell" aria-labelledby="listing-title">
                    <div class="listing-shell__header">
                        <div>
                            <h2 id="listing-title">All schools</h2>
                        </div>
                    </div>

                    <div class="listing-toolbar">
                        <label class="listing-search" for="school-search">
                            <svg class="ui-icon" aria-hidden="true"><use href="#icon-search"/></svg>
                            <input id="school-search" type="search" value="{{ request('search') }}" placeholder="Search schools, branches or plans" autocomplete="off" data-listing-search>
                            <kbd>/</kbd>
                        </label>
                        <div class="listing-toolbar-actions">
                            <button class="ui-button ui-button--outline" type="button" data-filter-toggle><svg class="ui-icon" aria-hidden="true"><use href="#icon-filter"/></svg><span>Advanced filters</span></button>
                            <label class="ui-button ui-button--outline listing-upload-button">
                                <svg class="ui-icon" aria-hidden="true"><use href="#icon-upload"/></svg><span>Import</span>
                                <input type="file" accept=".csv,.txt" data-import-input>
                            </label>
                            <button class="ui-button ui-button--outline" type="button" data-export><svg class="ui-icon" aria-hidden="true"><use href="#icon-download"/></svg><span>Export</span></button>
                            <div class="listing-menu-wrap">
                                <button class="ui-button ui-button--outline" type="button" data-columns-toggle aria-expanded="false"><svg class="ui-icon" aria-hidden="true"><use href="#icon-settings"/></svg><span>Columns</span></button>
                                <div class="listing-menu listing-columns-menu" data-columns-menu hidden>
                                    <strong>Visible columns</strong>
                                    @foreach (['name' => 'School', 'branch' => 'Branch', 'students' => 'Students', 'plan' => 'Plan', 'status' => 'Status', 'updated' => 'Last updated'] as $column => $label)
                                        <label><input type="checkbox" value="{{ $column }}" checked data-column-toggle> <span>{{ $label }}</span></label>
                                    @endforeach
                                </div>
                            </div>
                            <div class="listing-view-toggle" aria-label="Choose listing view" data-view-toggle data-view="table">
                                <button type="button" class="is-active" data-view-target="table" aria-label="Table view" aria-pressed="true"><svg class="ui-icon" aria-hidden="true"><use href="#icon-list"/></svg></button>
                                <button type="button" data-view-target="grid" aria-label="Grid view" aria-pressed="false"><svg class="ui-icon" aria-hidden="true"><use href="#icon-grid"/></svg></button>
                            </div>
                        </div>
                    </div>

                    <div class="advanced-filters" data-advanced-filters hidden>
                        <div class="listing-filter">
                            <label for="filter-status">Status</label>
                            <select id="filter-status" data-filter-status>
                                <option value="">All statuses</option>
                                @foreach ($statusLabels as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="listing-filter">
                            <label for="filter-branch">Branch</label>
                            <select id="filter-branch" data-filter-branch>
                                <option value="">All branches</option>
                                @foreach ($branchOptions as $branch)<option value="{{ $branch }}">{{ $branch }}</option>@endforeach
                            </select>
                        </div>
                        <div class="listing-filter">
                                <label for="filter-plan">Subscription</label>
                                <select id="filter-plan" data-filter-plan>
                                    <option value="">All plans</option>
                                    @foreach ($planOptions as $planOption)<option value="{{ $planOption }}">{{ $planOption }}</option>@endforeach
                                    <option value="â€”">Not configured</option>
                                </select>
                        </div>
                        <button class="listing-reset" type="button" data-filter-reset>Reset filters</button>
                    </div>

                    <div class="listing-meta">
                        <div><strong data-record-count>{{ $schoolCount }} {{ $recordLabel }}</strong><span data-selection-count hidden>0 selected</span></div>
                        <div class="listing-meta-actions">
                            <label class="bulk-action-select" data-bulk-controls hidden><span class="sr-only">Bulk action</span><select data-bulk-action><option value="">Bulk actions</option><option value="archive">Archive selected</option><option value="activate">Activate selected</option><option value="delete">Delete selected</option></select><button class="ui-button ui-button--outline" type="button" data-bulk-apply>Apply</button></label>
                            <span class="listing-hint">{{ $schoolCount }} {{ $schoolLabel }} across {{ $branchCount }} {{ $branchLabel }}</span>
                        </div>
                    </div>

                    <div class="listing-table-wrap" data-table-view tabindex="0" role="region" aria-labelledby="listing-title">
                        <table class="data-table listing-table">
                            <thead>
                                <tr>
                                    <th class="listing-check-cell"><input type="checkbox" aria-label="Select all visible schools" data-select-all></th>
                                    <th class="column-name"><button type="button" class="sort-button" data-sort="name">School <span>â†•</span></button></th>
                                    <th class="column-branch"><button type="button" class="sort-button" data-sort="branch">Branch <span>â†•</span></button></th>
                                    <th class="column-students"><button type="button" class="sort-button" data-sort="students">Students <span>â†•</span></button></th>
                                    <th class="column-plan"><button type="button" class="sort-button" data-sort="plan">Plan <span>â†•</span></button></th>
                                    <th class="column-status"><button type="button" class="sort-button" data-sort="status">Status <span>â†•</span></button></th>
                                    <th class="column-updated"><button type="button" class="sort-button" data-sort="updated">Last updated <span>â†•</span></button></th>
                                    <th><span class="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($schools as $school)
                                    @php($schoolStatusLabel = $statusLabels[$school['status']] ?? ucfirst(str_replace('_', ' ', $school['status'])))
                                    <tr data-listing-row data-id="{{ $school['id'] }}" data-name="{{ $school['name'] }}" data-email="{{ $school['email'] ?? '' }}" data-phone="{{ $school['phone'] ?? '' }}" data-address="{{ $school['address'] ?? '' }}" data-branch="{{ $school['branch'] }}" data-plan="{{ $school['plan'] }}" data-status="{{ $school['status'] }}" data-updated="{{ $school['updated_timestamp'] }}" data-students="{{ $school['students'] }}" data-search="{{ strtolower($school['name'].' '.$school['branch'].' '.$school['plan'].' '.$schoolStatusLabel) }}">
                                        <td class="listing-check-cell"><input type="checkbox" aria-label="Select {{ $school['name'] }}" data-row-select></td>
                                        <td class="column-name"><div class="listing-school-cell"><span class="school-avatar">{{ strtoupper(substr($school['name'], 0, 1)) }}</span><span><strong>{{ $school['name'] }}</strong><small>School #{{ str_pad($school['id'], 3, '0', STR_PAD_LEFT) }}</small></span></div></td>
                                        <td class="column-branch">{{ $school['branch'] }}</td>
                                        <td class="column-students">{{ $school['students'] }}</td>
                                        <td class="column-plan"><span class="plan-label">{{ $school['plan'] }}</span></td>
                                        <td class="column-status"><x-ui.badge :status="$school['status']">{{ $schoolStatusLabel }}</x-ui.badge></td>
                                        <td class="column-updated"><span class="muted-text">{{ $school['updated'] }}</span></td>
                                        <td><div class="listing-row-actions"><a class="listing-action" href="{{ route('super-admin.module', ['module' => 'school-details', 'school_id' => $school['id']]) }}" aria-label="View {{ $school['name'] }}">View</a><button class="listing-action" type="button" data-row-edit aria-label="Edit {{ $school['name'] }}"><svg class="ui-icon" aria-hidden="true"><use href="#icon-edit"/></svg></button>@if ($school['can_delete'])<button class="listing-action listing-action--danger" type="button" data-delete-record aria-label="Delete {{ $school['name'] }}"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button>@else<button class="listing-action listing-action--danger" type="button" disabled title="{{ $school['delete_reason'] }}" aria-label="Delete unavailable: {{ $school['delete_reason'] }}"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button>@endif</div></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="listing-empty" data-listing-empty hidden><strong>No schools found</strong><span>Try a different search or reset your filters.</span><button class="listing-reset" type="button" data-filter-reset>Reset filters</button></div>
                    </div>

                    <div class="listing-grid-view" data-grid-view hidden>
                        @foreach ($schools as $school)
                            @php($schoolStatusLabel = $statusLabels[$school['status']] ?? ucfirst(str_replace('_', ' ', $school['status'])))
                            <article class="listing-grid-card" data-listing-card data-id="{{ $school['id'] }}" data-name="{{ $school['name'] }}" data-email="{{ $school['email'] ?? '' }}" data-phone="{{ $school['phone'] ?? '' }}" data-address="{{ $school['address'] ?? '' }}" data-branch="{{ $school['branch'] }}" data-plan="{{ $school['plan'] }}" data-status="{{ $school['status'] }}" data-updated="{{ $school['updated_timestamp'] }}" data-students="{{ $school['students'] }}" data-search="{{ strtolower($school['name'].' '.$school['branch'].' '.$school['plan'].' '.$schoolStatusLabel) }}">
                                <div class="listing-grid-card__top"><span class="school-avatar">{{ strtoupper(substr($school['name'], 0, 1)) }}</span><input type="checkbox" aria-label="Select {{ $school['name'] }}" data-row-select></div>
                                <h3>{{ $school['name'] }}</h3><p>{{ $school['branch'] }} Â· {{ $school['students'] }} students</p>
                                <div class="listing-grid-card__footer"><x-ui.badge :status="$school['status']">{{ $schoolStatusLabel }}</x-ui.badge><span class="plan-label">{{ $school['plan'] }}</span></div>
                                <div class="listing-grid-card__actions"><a class="listing-action" href="{{ route('super-admin.module', ['module' => 'school-details', 'school_id' => $school['id']]) }}">View details</a><button class="listing-action" type="button" data-row-edit aria-label="Edit {{ $school['name'] }}"><svg class="ui-icon" aria-hidden="true"><use href="#icon-edit"/></svg></button>@if ($school['can_delete'])<button class="listing-action listing-action--danger" type="button" data-delete-record aria-label="Delete {{ $school['name'] }}"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button>@else<button class="listing-action listing-action--danger" type="button" disabled title="{{ $school['delete_reason'] }}" aria-label="Delete unavailable: {{ $school['delete_reason'] }}"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button>@endif</div>
                            </article>
                        @endforeach
                    </div>

                    <div class="listing-pagination" aria-label="Pagination">
                        <span data-page-info>{{ $schoolCount ? 'Showing 1â€“'.min(4, $schoolCount).' of '.$schoolCount : 'Showing 0 of 0' }}</span>
                        <div><button class="listing-page-button" type="button" data-page-prev disabled>â† Previous</button><button class="listing-page-button is-current" type="button" data-page-button="1">1</button><button class="listing-page-button" type="button" data-page-button="2" @if($schoolCount <= 4) hidden @endif>2</button><button class="listing-page-button" type="button" data-page-next @if($schoolCount <= 4) disabled @endif>Next â†’</button></div>
                    </div>
                </section>
            </div>
</div>

        <div class="ui-modal" data-confirm-modal aria-hidden="true">
            <div class="ui-modal__backdrop" data-confirm-cancel></div>
            <div class="ui-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
                <div class="ui-modal__header"><div><p class="eyebrow">Destructive action</p><h2 id="confirm-title">Delete this school?</h2></div><button class="ui-button ui-button--icon" type="button" data-confirm-cancel aria-label="Close confirmation"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button></div>
                <p class="modal-copy" data-confirm-copy>This will remove the school from the active directory. This action cannot be undone.</p>
                <div class="ui-modal__actions"><x-ui.button variant="outline" data-confirm-cancel>Cancel</x-ui.button><x-ui.button variant="danger" data-confirm-accept>Delete school</x-ui.button></div>
            </div>
        </div>

        <div @class(['ui-modal', 'is-open' => $showCreateForm]) data-create-modal aria-hidden="{{ $showCreateForm ? 'false' : 'true' }}">
            <div class="ui-modal__backdrop" data-create-close></div>
            <div class="ui-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="create-title">
                <div class="ui-modal__header"><div><p class="eyebrow">Quick create</p><h2 id="create-title">Add a school</h2></div><button class="ui-button ui-button--icon" type="button" data-create-close aria-label="Close form"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button></div>
                <form class="listing-create-form" method="POST" action="{{ route('super-admin.schools.directory.store') }}" data-create-form>
                    @csrf
                    @if ($retryCreateSchool)
                        <div class="module-card" role="alert" data-flash-toast="error">School could not be created. Check the highlighted fields.</div>
                    @endif
                    <div class="module-form-grid">
                        <x-ui.input label="School name" name="name" id="create-school-name" placeholder="e.g. Westside Academy" :value="$createSchoolValue('name')" :error="$createSchoolErrors->first('name')" required />
                        <x-ui.input label="Email" name="email" id="create-school-email" type="email" :value="$createSchoolValue('email')" :error="$createSchoolErrors->first('email')" />
                        <x-ui.input label="Phone" name="phone" id="create-school-phone" type="tel" :value="$createSchoolValue('phone')" :error="$createSchoolErrors->first('phone')" />
                        <x-ui.input label="Address" name="address" id="create-school-address" :value="$createSchoolValue('address')" :error="$createSchoolErrors->first('address')" />
                        <x-ui.input label="Branch name" name="branch_name" placeholder="Main Campus" :value="$createSchoolValue('branch_name')" :error="$createSchoolErrors->first('branch_name')" />
                        <x-ui.input label="Branch code" name="branch_code" :value="$createSchoolValue('branch_code', 'MAIN')" :error="$createSchoolErrors->first('branch_code')" />
                        <x-ui.input label="School admin name" name="admin_name" :value="$createSchoolValue('admin_name')" :error="$createSchoolErrors->first('admin_name')" required />
                        <x-ui.input label="School admin email" name="admin_email" type="email" :value="$createSchoolValue('admin_email')" :error="$createSchoolErrors->first('admin_email')" required autocomplete="username" />
                        <x-ui.input label="School admin password" name="admin_password" type="password" help="Use at least 12 characters." :error="$createSchoolErrors->first('admin_password')" required minlength="12" autocomplete="new-password" />
                        <x-ui.input label="Confirm admin password" name="admin_password_confirmation" type="password" required minlength="12" autocomplete="new-password" />
                    </div>
                    <label class="ui-field">
                        <span class="ui-field__label">Status</span>
                        <select class="ui-field__input" name="status" required>
                            @foreach (['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended'] as $statusValue => $statusLabel)
                                <option value="{{ $statusValue }}" @selected($statusValue === ($retryCreateSchool ? old('status') : 'active'))>{{ $statusLabel }}</option>
                            @endforeach
                        </select>
                        @if ($createSchoolErrors->has('status'))
                            <span class="ui-field__message">{{ $createSchoolErrors->first('status') }}</span>
                        @endif
                    </label>
                    <div class="ui-modal__actions"><x-ui.button variant="outline" type="button" data-create-close>Cancel</x-ui.button><x-ui.button type="submit">Create school</x-ui.button></div>
                </form>
            </div>
        </div>

        <div class="ui-modal" data-edit-modal aria-hidden="true">
            <div class="ui-modal__backdrop" data-edit-close></div>
            <div class="ui-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="edit-title">
                <div class="ui-modal__header"><div><p class="eyebrow">Directory record</p><h2 id="edit-title">Edit school</h2></div><button class="ui-button ui-button--icon" type="button" data-edit-close aria-label="Close form"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button></div>
                <form class="listing-create-form" method="POST" data-edit-form>
                    @csrf @method('PATCH')
                    <div class="module-form-grid"><x-ui.input label="School name" name="name" data-edit-field="name" required /><x-ui.input label="Email" name="email" type="email" data-edit-field="email" /><x-ui.input label="Phone" name="phone" type="tel" data-edit-field="phone" /><x-ui.input label="Address" name="address" data-edit-field="address" /></div>
                    <label class="ui-field"><span class="ui-field__label">Status</span><select class="ui-field__input" name="status" data-edit-field="status" required><option value="active">Active</option><option value="inactive">Inactive</option><option value="suspended">Suspended</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="rejected">Rejected</option></select></label>
                    <div class="ui-modal__actions"><x-ui.button variant="outline" type="button" data-edit-close>Cancel</x-ui.button><x-ui.button type="submit">Save changes</x-ui.button></div>
                </form>
            </div>
        </div>

        <form method="POST" action="{{ route('super-admin.schools.import') }}" enctype="multipart/form-data" data-import-form hidden>@csrf<input type="file" name="file" data-import-file></form>
@endsection

@push('scripts')
        @include('super-admin.partials.scripts')

        <script>
            (() => {

                const rows = [...document.querySelectorAll('[data-listing-row]')];
                const cards = [...document.querySelectorAll('[data-listing-card]')];
                const state = { query: @json(request('search', '')), status: '', branch: '', plan: '', sort: 'name', direction: 'asc', page: 1, view: 'table' };
                const pageSize = 4;
                const selectedCount = document.querySelector('[data-selection-count]');
                const bulkControls = document.querySelector('[data-bulk-controls]');
                const showToast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);
                const selectedIds = () => [...new Set([...document.querySelectorAll('[data-row-select]:checked')].map((checkbox) => checkbox.closest('[data-id]')?.dataset.id).filter(Boolean))];
                const updateSelection = () => {
                    const selected = selectedIds().length;
                    selectedCount.textContent = `${selected} selected`;
                    selectedCount.hidden = selected === 0;
                    bulkControls.hidden = selected === 0;
                    const connectedRows = rows.filter((row) => row.isConnected && !row.hidden);
                    document.querySelector('[data-select-all]').checked = connectedRows.length > 0 && connectedRows.every((row) => row.querySelector('[data-row-select]').checked);
                };
                const matches = (item) => {
                    const query = state.query.trim().toLowerCase();
                    return (!query || item.dataset.search.includes(query))
                        && (!state.status || item.dataset.status === state.status)
                        && (!state.branch || item.dataset.branch.split(',').map((branch) => branch.trim()).includes(state.branch))
                        && (!state.plan || item.dataset.plan === state.plan);
                };
                const filtered = () => rows.filter((item) => item.isConnected && matches(item)).sort((a, b) => {
                    const first = (a.dataset[state.sort] || '').toLowerCase();
                    const second = (b.dataset[state.sort] || '').toLowerCase();
                    const result = ['students', 'updated'].includes(state.sort)
                        ? Number(first.replaceAll(',', '')) - Number(second.replaceAll(',', ''))
                        : first.localeCompare(second);
                    return state.direction === 'asc' ? result : -result;
                });
                const cardsById = new Map(cards.map((card) => [card.dataset.id, card]));
                const tableBody = document.querySelector('[data-table-view] tbody');
                const gridView = document.querySelector('[data-grid-view]');
                const sortControls = [...document.querySelectorAll('[data-sort]')];
                const render = () => {
                    const items = filtered();
                    const totalPages = Math.max(1, Math.ceil(items.length / pageSize));
                    state.page = Math.min(state.page, totalPages);
                    const visibleIds = new Set(items.slice((state.page - 1) * pageSize, state.page * pageSize).map((item) => item.dataset.id));
                    rows.forEach((row) => { row.hidden = !visibleIds.has(row.dataset.id); });
                    cards.forEach((card) => { card.hidden = !visibleIds.has(card.dataset.id); });
                    items.filter((row) => visibleIds.has(row.dataset.id)).forEach((row) => {
                        tableBody.append(row);
                        const card = cardsById.get(row.dataset.id);
                        if (card) gridView.append(card);
                    });
                    sortControls.forEach((control) => {
                        const heading = control.closest('th');
                        if (control.dataset.sort === state.sort) {
                            heading?.setAttribute('aria-sort', state.direction === 'asc' ? 'ascending' : 'descending');
                        } else {
                            heading?.removeAttribute('aria-sort');
                        }
                    });
                    document.querySelector('[data-record-count]').textContent = `${items.length} ${items.length === 1 ? 'record' : 'records'}`;
                    document.querySelector('[data-listing-empty]').hidden = items.length !== 0;
                    document.querySelector('[data-page-info]').textContent = items.length ? `Showing ${(state.page - 1) * pageSize + 1}â€“${Math.min(state.page * pageSize, items.length)} of ${items.length}` : 'Showing 0 of 0';
                    document.querySelector('[data-page-prev]').disabled = state.page === 1;
                    document.querySelector('[data-page-next]').disabled = state.page === totalPages;
                    document.querySelectorAll('[data-page-button]').forEach((button) => button.classList.toggle('is-current', Number(button.dataset.pageButton) === state.page));
                    document.querySelector('[data-page-button="2"]').hidden = totalPages < 2;
                    updateSelection();
                };
                let modalOpener = null;
                const openModal = (modal) => { modalOpener = document.activeElement; modal.classList.add('is-open'); modal.setAttribute('aria-hidden', 'false'); modal.querySelector('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled])')?.focus() ?? modal.querySelector('[data-confirm-cancel], [data-create-close], [data-edit-close]')?.focus(); };
                const closeModal = (modal) => { modal.classList.remove('is-open'); modal.setAttribute('aria-hidden', 'true'); modalOpener?.focus?.(); modalOpener = null; };
                document.querySelectorAll('.ui-modal').forEach((modal) => modal.addEventListener('keydown', (event) => {
                    if (event.key !== 'Tab') return;
                    const focusable = [...modal.querySelectorAll('button:not([disabled]), [href], input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled])')];
                    if (focusable.length === 0) return;
                    const first = focusable[0]; const last = focusable[focusable.length - 1];
                    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
                }));
                const confirmModal = document.querySelector('[data-confirm-modal]');
                const editModal = document.querySelector('[data-edit-modal]');
                const editForm = document.querySelector('[data-edit-form]');
                const mutationControls = [...document.querySelectorAll('[data-bulk-apply], [data-confirm-accept], [data-import-input], [data-delete-record]:not(:disabled)')];
                let directoryMutationPending = false;
                const submitDirectoryMutation = (form) => {
                    if (directoryMutationPending) return;
                    directoryMutationPending = true;
                    mutationControls.forEach((control) => { control.disabled = true; });
                    form.requestSubmit();
                };
                window.addEventListener('pageshow', () => {
                    if (!directoryMutationPending) return;
                    directoryMutationPending = false;
                    mutationControls.forEach((control) => { control.disabled = false; });
                });
                let confirmAction = null;
                document.querySelectorAll('[data-delete-record]').forEach((button) => button.addEventListener('click', (event) => {
                    const target = event.currentTarget.closest('[data-listing-row], [data-listing-card]');
                    const name = target?.dataset.name || 'this school';
                    document.querySelector('[data-confirm-copy]').textContent = `This will remove ${name} from the active directory. This action cannot be undone.`;
                    confirmAction = () => {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = `${@json(url('/platform/schools'))}/${target.dataset.id}`;
                        form.innerHTML = `<input type="hidden" name="_token" value="${@json(csrf_token())}"><input type="hidden" name="_method" value="DELETE">`;
                        document.body.append(form);
                        submitDirectoryMutation(form);
                    };
                    openModal(confirmModal);
                }));
                document.querySelector('[data-confirm-accept]').addEventListener('click', () => confirmAction?.());
                document.querySelectorAll('[data-confirm-cancel]').forEach((button) => button.addEventListener('click', () => closeModal(confirmModal)));
                document.querySelectorAll('[data-row-edit]').forEach((button) => button.addEventListener('click', (event) => {
                    const target = event.currentTarget.closest('[data-listing-row], [data-listing-card]');
                    editForm.action = `${@json(url('/platform/schools'))}/${target.dataset.id}`;
                    editForm.querySelector('[data-edit-field="name"]').value = target.dataset.name || '';
                    editForm.querySelector('[data-edit-field="email"]').value = target.dataset.email || '';
                    editForm.querySelector('[data-edit-field="phone"]').value = target.dataset.phone || '';
                    editForm.querySelector('[data-edit-field="address"]').value = target.dataset.address || '';
                    editForm.querySelector('[data-edit-field="status"]').value = target.dataset.status || 'active';
                    openModal(editModal);
                }));
                document.querySelector('[data-listing-search]').addEventListener('input', (event) => { state.query = event.target.value; state.page = 1; render(); });
                [['[data-filter-status]', 'status'], ['[data-filter-branch]', 'branch'], ['[data-filter-plan]', 'plan']].forEach(([selector, key]) => document.querySelector(selector).addEventListener('change', (event) => { state[key] = event.target.value; state.page = 1; render(); }));
                document.querySelectorAll('[data-filter-reset]').forEach((button) => button.addEventListener('click', () => { state.query = state.status = state.branch = state.plan = ''; state.page = 1; document.querySelector('[data-listing-search]').value = ''; document.querySelectorAll('[data-advanced-filters] select').forEach((select) => { select.value = ''; }); render(); }));
                document.querySelector('[data-filter-toggle]').addEventListener('click', (event) => { const panel = document.querySelector('[data-advanced-filters]'); panel.hidden = !panel.hidden; panel.classList.toggle('is-open', !panel.hidden); event.currentTarget.setAttribute('aria-expanded', String(!panel.hidden)); });
                document.querySelectorAll('[data-sort]').forEach((button) => button.addEventListener('click', () => { state.direction = state.sort === button.dataset.sort && state.direction === 'asc' ? 'desc' : 'asc'; state.sort = button.dataset.sort; render(); }));
                document.querySelector('[data-select-all]').addEventListener('change', (event) => { rows.filter((row) => !row.hidden).forEach((row) => { row.querySelector('[data-row-select]').checked = event.target.checked; }); cards.filter((card) => !card.hidden).forEach((card) => { card.querySelector('[data-row-select]').checked = event.target.checked; }); updateSelection(); });
                document.querySelectorAll('[data-row-select]').forEach((checkbox) => checkbox.addEventListener('change', (event) => { const id = event.currentTarget.closest('[data-id]')?.dataset.id; document.querySelectorAll(`[data-id="${id}"] [data-row-select]`).forEach((peer) => { peer.checked = event.currentTarget.checked; }); updateSelection(); }));
                document.querySelector('[data-bulk-apply]').addEventListener('click', () => {
                    const action = document.querySelector('[data-bulk-action]').value;
                    const ids = selectedIds();
                    if (!action) return showToast('Choose a bulk action first.', 'warning');
                    if (!ids.length) return showToast('Select at least one school.', 'warning');
                    const submit = () => {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = @json(route('super-admin.schools.bulk'));
                        form.innerHTML = `<input type="hidden" name="_token" value="${@json(csrf_token())}"><input type="hidden" name="action" value="${action}">${ids.map((id) => `<input type="hidden" name="ids[]" value="${id}">`).join('')}`;
                        document.body.append(form);
                        submitDirectoryMutation(form);
                    };
                    if (action === 'delete') {
                        confirmAction = submit;
                        document.querySelector('[data-confirm-copy]').textContent = `This will remove ${ids.length} selected schools. This action cannot be undone.`;
                        openModal(confirmModal);
                        return;
                    }
                    submit();
                });
                document.querySelector('[data-export]').addEventListener('click', () => { const csv = ['School,Branch,Students,Plan,Status,Last updated', ...filtered().map((row) => [row.dataset.name, row.dataset.branch, row.querySelector('.column-students')?.textContent.trim(), row.dataset.plan, row.dataset.status, row.querySelector('.column-updated')?.textContent.trim()].map((value) => `"${String(value).replaceAll('"', '""')}"`).join(','))].join('\n'); const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv' })); const link = document.createElement('a'); link.href = url; link.download = 'schools-export.csv'; link.click(); URL.revokeObjectURL(url); showToast('Your filtered school list is downloading.', 'success'); });
                document.querySelector('[data-import-input]').addEventListener('change', (event) => { const file = event.target.files[0]; if (!file) return; if (file.size > 5 * 1024 * 1024) return showToast('Import files must be smaller than 5 MB.', 'error'); const importFile = document.querySelector('[data-import-file]'); importFile.files = event.target.files; submitDirectoryMutation(document.querySelector('[data-import-form]')); });
                const columnsMenu = document.querySelector('[data-columns-menu]');
                document.querySelector('[data-columns-toggle]').addEventListener('click', () => { columnsMenu.hidden = !columnsMenu.hidden; });
                document.querySelectorAll('[data-column-toggle]').forEach((checkbox) => checkbox.addEventListener('change', (event) => { document.querySelectorAll(`.column-${event.target.value}`).forEach((cell) => { cell.hidden = !event.target.checked; }); }));
                document.querySelectorAll('[data-view-target]').forEach((button) => button.addEventListener('click', () => { state.view = button.dataset.viewTarget; document.querySelector('[data-table-view]').hidden = state.view !== 'table'; document.querySelector('[data-grid-view]').hidden = state.view !== 'grid'; document.querySelector('[data-view-toggle]')?.setAttribute('data-view', state.view); document.querySelectorAll('[data-view-target]').forEach((item) => { const isActive = item === button; item.classList.toggle('is-active', isActive); item.setAttribute('aria-pressed', String(isActive)); }); render(); }));
                document.querySelectorAll('[data-page-button]').forEach((button) => button.addEventListener('click', () => { state.page = Number(button.dataset.pageButton); render(); }));
                document.querySelector('[data-page-prev]').addEventListener('click', () => { state.page--; render(); });
                document.querySelector('[data-page-next]').addEventListener('click', () => { state.page++; render(); });
                const createModal = document.querySelector('[data-create-modal]');
                document.querySelector('[data-open-create]').addEventListener('click', () => openModal(createModal));
                document.querySelectorAll('[data-create-close]').forEach((button) => button.addEventListener('click', () => closeModal(createModal)));
                document.querySelectorAll('[data-edit-close]').forEach((button) => button.addEventListener('click', () => closeModal(editModal)));
                document.addEventListener('keydown', (event) => { if (event.key === '/') { const target = document.activeElement; if (!['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) { event.preventDefault(); document.querySelector('[data-listing-search]').focus(); } } if (event.key === 'Escape') { closeModal(confirmModal); closeModal(createModal); closeModal(editModal); columnsMenu.hidden = true; } });
                document.querySelector('[data-listing-search]').value = state.query;
                render();
            })();
        </script>
@endpush
