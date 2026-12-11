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
            <label class="operations-field"><span>Status</span><select name="status" required>@foreach(['draft' => 'Draft', 'active' => 'Active', 'pending' => 'Pending', 'approved' => 'Approved', 'completed' => 'Completed', 'closed' => 'Closed', 'archived' => 'Archived'] as $value => $label)<option value="{{ $value }}" @selected(old('status', 'draft') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Notes</span><textarea name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Records are stored against {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Save record</button></div>
    </form>
</section>

<section class="module-card operations-list-card" data-operations-list data-operations-import-url="{{ route('school-admin.workspace.records.import', ['module' => $module, 'screen' => $screen]) }}">
    <div class="operations-toolbar">
        <label class="operations-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search {{ strtolower($screenConfig['title']) }}" data-operations-search aria-label="Search {{ $screenConfig['title'] }}"><kbd>/</kbd></label>
        <div class="operations-toolbar-actions">
            <select data-operations-status aria-label="Filter by status"><option value="">All statuses</option><option value="draft">Draft</option><option value="active">Active</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="completed">Completed</option><option value="closed">Closed</option><option value="archived">Archived</option></select>
            <button class="ui-button ui-button--outline" type="button" data-operations-filter aria-expanded="false">Filters</button>
            <button class="ui-button ui-button--quiet" type="button" data-operations-reset hidden>Clear</button>
            <label class="ui-button ui-button--outline operations-upload"><svg class="icon icon-sm"><use href="#icon-upload"/></svg>Import CSV<input type="file" accept=".csv,.txt" data-operations-import></label>
            <button class="ui-button ui-button--outline" type="button" data-operations-export><svg class="icon icon-sm"><use href="#icon-download"/></svg>Export</button>
        </div>
    </div>
    <div class="operations-list-meta"><strong><span data-operations-count>{{ count($rows) }}</span> records</strong><span>Search, filters, export and bulk actions use this school’s saved data.</span><span data-operations-selection>0 selected</span><button class="operations-text-button" type="button" data-operations-bulk disabled>Bulk actions</button></div>
    <form class="operations-bulk-form" method="POST" action="{{ route('school-admin.workspace.records.bulk', ['module' => $module, 'screen' => $screen]) }}" data-operations-bulk-form hidden>
        @csrf
        <label>Status action<select name="action" data-operations-bulk-action><option value="status">Set status</option><option value="delete">Delete selected</option></select></label>
        <label data-operations-bulk-status>New status<select name="status"><option value="active">Active</option><option value="pending">Pending</option><option value="completed">Completed</option><option value="archived">Archived</option></select></label>
        <div data-operations-bulk-ids></div>
        <button class="ui-button ui-button--primary" type="submit">Apply</button>
    </form>
    <div class="operations-table-wrap"><table class="data-table operations-table" data-operations-table><thead><tr><th><input type="checkbox" data-operations-select-all aria-label="Select all records"></th><th data-operations-column="name">Record</th><th data-operations-column="detail">Details</th><th data-operations-column="owner">Owner</th><th data-operations-column="effective_date">Effective date</th><th data-operations-column="updated">Updated</th><th data-operations-column="status">Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($rows as $row)
            <tr data-operations-row data-search="{{ strtolower(implode(' ', array_map(fn ($value) => (string) $value, $row))) }}" data-status="{{ $row['raw_status'] ?? strtolower(str_replace(' ', '_', $row['status'] ?? '')) }}">
                <td><input type="checkbox" value="{{ $row['id'] }}" data-operations-select aria-label="Select {{ $row['name'] }}"></td>
                <td data-operations-column="name"><strong>{{ $row['name'] }}</strong>@if(!empty($row['notes']))<small>{{ $row['notes'] }}</small>@endif</td>
                <td data-operations-column="detail">{{ $row['detail'] ?? '—' }}</td>
                <td data-operations-column="owner">{{ $row['owner'] ?? '—' }}</td>
                <td data-operations-column="effective_date">{{ $row['effective_date'] ?: '—' }}</td>
                <td data-operations-column="updated">{{ $row['updated'] }}</td>
                <td data-operations-column="status"><x-ui.badge :status="$row['raw_status'] ?? 'draft'">{{ $row['status'] }}</x-ui.badge></td>
                <td><details class="operations-record-menu"><summary class="operations-row-button">Manage</summary><form method="POST" action="{{ route('school-admin.workspace.records.update', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" class="operations-record-edit">@csrf @method('PATCH')<label>Name<input name="name" value="{{ $row['name'] }}" required maxlength="180"></label><label>Detail<input name="detail" value="{{ $row['detail'] === '—' ? '' : $row['detail'] }}" maxlength="255"></label><label>Owner<input name="owner" value="{{ $row['owner'] === '—' ? '' : $row['owner'] }}" maxlength="180"></label><label>Date<input name="effective_date" type="date" value="{{ $row['effective_date'] }}"></label><label>Status<select name="status">@foreach(['draft', 'active', 'pending', 'approved', 'completed', 'closed', 'archived'] as $status)<option value="{{ $status }}" @selected(($row['raw_status'] ?? '') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label><label>Notes<textarea name="notes" rows="3" maxlength="5000">{{ $row['notes'] }}</textarea></label><button class="ui-button ui-button--primary" type="submit">Save changes</button></form><form method="POST" action="{{ route('school-admin.workspace.records.destroy', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" data-confirm="Delete {{ $row['name'] }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete record</button></form></details></td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No {{ strtolower($screenConfig['title']) }} yet</strong><span>Create a record above or import a CSV to start using this workspace.</span></div></td></tr>
        @endforelse
    </tbody></table><div class="operations-empty" data-operations-empty @if(count($rows)) hidden @endif><strong>No records match these filters</strong><span>Try a different search or reset the filters.</span></div></div>
    <div class="operations-list-footer"><span>Showing <strong data-operations-footer-count>{{ count($rows) }}</strong> of {{ count($rows) }} records</span><div><label class="operations-page-size">Rows <select data-operations-page-size aria-label="Rows per page"><option>10</option><option>25</option><option>50</option><option>100</option></select></label><button class="operations-page-button" type="button" data-operations-prev disabled aria-label="Previous page">‹</button><button class="operations-page-button is-current" type="button" data-operations-page>1</button><button class="operations-page-button" type="button" data-operations-next disabled aria-label="Next page">›</button></div></div>
</section>
