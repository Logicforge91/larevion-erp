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
            $showCreateForm = session('open_school_create') || $retryCreateSchool;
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

        <script>window.__schoolsConfig = { search: @js(request('search', '')), csrf: @js(csrf_token()), baseUrl: @js(url('/schools')), bulkUrl: @js(route('super-admin.schools.bulk')) };</script>
@vite('resources/js/schools.js')
@endpush
