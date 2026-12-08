@php($kind = $screenConfig['kind'])
<div class="operations-page" data-operations-kind="{{ $kind }}">
    <div class="operations-breadcrumbs"><a href="{{ route('school-admin.dashboard') }}">School Admin</a><span>/</span><a href="{{ route('school-admin.operations.index', ['module' => $module]) }}">{{ $moduleConfig['label'] }}</a><span>/</span><strong>{{ $screenConfig['title'] }}</strong></div>

    <section class="operations-page-heading">
        <div>
            <span class="operations-eyebrow"><svg class="icon icon-sm"><use href="#icon-{{ $moduleConfig['icon'] }}"/></svg>{{ $moduleConfig['label'] }} management</span>
            <h1>{{ $screenConfig['title'] }}</h1>
            <p>{{ $screenConfig['description'] }}</p>
        </div>
        <div class="operations-heading-actions">
            @if ($module === 'reports')
                <button class="ui-button ui-button--outline" type="button" data-operations-print><svg class="icon icon-sm"><use href="#icon-download"/></svg>PDF</button>
                <button class="ui-button ui-button--outline" type="button" data-operations-toast="Excel export queued"><svg class="icon icon-sm"><use href="#icon-download"/></svg>Excel</button>
            @endif
            <button class="ui-button ui-button--primary" type="button" data-operations-toast="{{ $screenConfig['action'] }} opened"><svg class="icon icon-sm"><use href="#icon-plus"/></svg>{{ $screenConfig['action'] }}</button>
        </div>
    </section>

    <section class="operations-stat-grid" aria-label="{{ $moduleConfig['label'] }} summary">
        @foreach ($stats as $stat)
            <article class="operations-stat-card">
                <div class="operations-stat-card__top"><span class="operations-stat-icon operations-stat-icon--{{ $stat['tone'] }}"><svg class="icon"><use href="#icon-{{ $stat['icon'] }}"/></svg></span><span class="operations-stat-live">Live</span></div>
                <strong>{{ $stat['value'] }}</strong><span>{{ $stat['label'] }}</span><small>{{ $stat['hint'] }}</small>
            </article>
        @endforeach
    </section>

    @if ($kind === 'form')
        <section class="operations-form-layout">
            <article class="module-card operations-form-card">
                <div class="module-card__heading"><div><h2>{{ $screenConfig['title'] }} details</h2><p>Fields can be configured by school administrators and permission groups.</p></div><span class="operations-required-note">* Required where marked</span></div>
                <form class="operations-form" data-operations-form>
                    <div class="operations-field-grid">
                        @foreach ($fields as $field)
                            <label class="operations-field {{ $field['type'] === 'textarea' ? 'operations-field--wide' : '' }}">
                                <span>{{ $field['label'] }}@if ($loop->first)<em>*</em>@endif</span>
                                @if ($field['type'] === 'select')
                                    <select><option value="">Select {{ strtolower($field['label']) }}</option>@foreach ($field['options'] as $option)<option>{{ $option }}</option>@endforeach</select>
                                @elseif ($field['type'] === 'textarea')
                                    <textarea rows="4" placeholder="{{ $field['placeholder'] }}"></textarea>
                                @else
                                    <input type="{{ $field['type'] }}" placeholder="{{ $field['placeholder'] }}">
                                @endif
                            </label>
                        @endforeach
                    </div>
                    <div class="operations-upload"><span class="operations-upload__icon"><svg class="icon"><use href="#icon-upload"/></svg></span><span><strong>Supporting files</strong><small>Drag and drop files here, or choose from your device · PDF, JPG or PNG</small></span><button class="ui-button ui-button--outline" type="button" data-operations-toast="File picker opened">Choose files</button></div>
                    <div class="operations-form-footer"><span><svg class="icon icon-sm"><use href="#icon-check"/></svg>Changes are saved to the activity history.</span><div><button class="ui-button ui-button--quiet" type="button" data-operations-toast="Draft saved">Save draft</button><button class="ui-button ui-button--primary" type="submit">Save and continue <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button></div></div>
                </form>
            </article>
            <aside class="operations-side-stack">
                <article class="module-card operations-side-card"><div class="module-card__heading"><div><h2>Workflow checklist</h2><p>Keep the record complete and reviewable.</p></div></div><div class="operations-checklist"><div class="is-complete"><span><svg class="icon icon-sm"><use href="#icon-check"/></svg></span><div><strong>Core details</strong><small>Required fields configured</small></div></div><div><span>2</span><div><strong>Supporting files</strong><small>Optional documents and notes</small></div></div><div><span>3</span><div><strong>Review and publish</strong><small>Permission-aware approval</small></div></div></div></article>
                <article class="module-card operations-side-card operations-permission-card"><span class="operations-side-icon"><svg class="icon"><use href="#icon-settings"/></svg></span><h2>School controls</h2><p>Field visibility, approvals and branding can be configured per school and branch.</p><button class="operations-text-button" type="button" data-operations-toast="Configuration opened">Manage configuration <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button></article>
            </aside>
        </section>
    @elseif ($kind === 'detail')
        <section class="operations-detail-layout">
            <article class="module-card operations-detail-card">
                <div class="operations-profile-header"><span class="operations-profile-avatar">{{ substr($screenConfig['title'], 0, 2) }}</span><div><span class="operations-eyebrow">{{ $moduleConfig['label'] }} record</span><h2>{{ $detailBlocks[0]['value'] }}</h2><p>Permission-aware profile and activity overview</p></div><x-ui.badge status="information">{{ $module === 'health' ? 'Restricted' : 'Ready for review' }}</x-ui.badge></div>
                <div class="operations-detail-grid">@foreach ($detailBlocks as $block)<div><span>{{ $block['label'] }}</span><strong>{{ $block['value'] }}</strong></div>@endforeach</div>
                @if ($module === 'health')<div class="operations-privacy-note"><svg class="icon"><use href="#icon-warning"/></svg><span><strong>Restricted health record</strong><small>Only authorized health staff and designated school leaders can view or change this information. Access is logged.</small></span></div>@endif
            </article>
            <article class="module-card operations-activity-card"><div class="module-card__heading"><div><h2>Activity history</h2><p>Recent authorized changes</p></div><button class="operations-icon-button" type="button" data-operations-toast="Audit history opened" aria-label="Open audit history"><svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button></div><div class="operations-timeline"><div><span class="is-current"></span><p><strong>Record reviewed</strong><small>Alex Silva · Today, 10:20</small></p></div><div><span></span><p><strong>Supporting details updated</strong><small>Operations team · Yesterday, 16:42</small></p></div><div><span></span><p><strong>Record created</strong><small>System · 18 Oct 2026, 09:10</small></p></div></div></article>
        </section>
    @elseif ($kind === 'workflow')
        <section class="operations-workflow-layout">
            <article class="module-card operations-workflow-card"><div class="module-card__heading"><div><h2>{{ $screenConfig['title'] }} workflow</h2><p>Complete each step before moving the record to the next state.</p></div><x-ui.badge status="pending">In progress</x-ui.badge></div><div class="operations-stepper" data-operations-stepper>@foreach (['Prepare', 'Review', 'Approve', 'Complete'] as $step)<div class="operations-step {{ $loop->first ? 'is-current' : '' }}" data-step="{{ $loop->index }}"><span>{{ $loop->iteration }}</span><strong>{{ $step }}</strong></div>@endforeach</div><div class="operations-workflow-body"><div class="operations-workflow-copy"><span class="operations-side-icon"><svg class="icon"><use href="#icon-check"/></svg></span><div><h3>Ready for {{ $screenConfig['title'] }}</h3><p>Use the sample records below to validate your approval, publishing, generation or handoff workflow.</p></div></div><div class="operations-workflow-actions"><button class="ui-button ui-button--quiet" type="button" data-operations-toast="Workflow saved as draft">Save draft</button><button class="ui-button ui-button--primary" type="button" data-operations-workflow>Continue to review <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button></div></div></article>
            <article class="module-card operations-workflow-list"><div class="module-card__heading"><div><h2>Current queue</h2><p>{{ count($rows) }} records require attention.</p></div><button class="operations-text-button" type="button" data-operations-toast="Queue filters opened">Filter <svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button></div>@foreach ($rows as $row)<div class="operations-queue-row"><span class="operations-queue-marker"><svg class="icon icon-sm"><use href="#icon-report"/></svg></span><div><strong>{{ $row['name'] }}</strong><small>{{ $row['detail'] }} · {{ $row['updated'] }}</small></div><x-ui.badge :status="$row['tone']">{{ $row['status'] }}</x-ui.badge></div>@endforeach</article>
        </section>
    @elseif ($kind === 'calendar')
        <section class="operations-calendar-layout">
            <article class="module-card operations-calendar-card"><div class="module-card__heading"><div><h2>October 2026</h2><p>Events across all branches and academic groups.</p></div><div class="operations-calendar-actions"><button class="operations-icon-button" type="button" data-operations-toast="Previous month" aria-label="Previous month">‹</button><button class="operations-icon-button" type="button" data-operations-toast="Next month" aria-label="Next month">›</button></div></div><div class="operations-calendar-grid"><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>@foreach (range(1, 30) as $day)<button type="button" class="operations-calendar-day {{ in_array($day, [5, 12, 21, 28], true) ? 'has-event' : '' }} {{ $day === 21 ? 'is-today' : '' }}" data-operations-toast="October {{ $day }} selected"><b>{{ $day }}</b>@if (in_array($day, [5, 12, 21, 28], true))<small>{{ ['5' => 'Sports', '12' => 'Exhibition', '21' => 'Review', '28' => 'Orientation'][(string) $day] }}</small>@endif</button>@endforeach</div></article>
            <article class="module-card operations-event-list"><div class="module-card__heading"><div><h2>Upcoming events</h2><p>Next scheduled activities</p></div></div>@foreach ($rows as $row)<div class="operations-event-row"><span class="operations-event-date">{{ substr($row['updated'], 0, 2) }}</span><div><strong>{{ $row['name'] }}</strong><small>{{ $row['detail'] }} · {{ $row['owner'] }} participants</small></div><x-ui.badge :status="$row['tone']">{{ $row['status'] }}</x-ui.badge></div>@endforeach</article>
        </section>
    @else
        <section class="module-card operations-list-card">
            <div class="operations-toolbar"><label class="operations-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search {{ strtolower($screenConfig['title']) }}" data-operations-search><kbd>/</kbd></label><div class="operations-toolbar-actions"><select data-operations-status><option value="">All statuses</option><option>Active</option><option>Pending</option><option>Approved</option><option>Open</option><option>Draft</option></select><button class="ui-button ui-button--outline" type="button" data-operations-toast="Advanced filters opened"><svg class="icon icon-sm"><use href="#icon-settings"/></svg>Filters</button><button class="ui-button ui-button--outline" type="button" data-operations-toast="Column settings opened">Columns</button></div></div>
            <div class="operations-list-meta"><strong><span data-operations-count>{{ count($rows) }}</span> records</strong><span>Demo data · Production permissions apply</span><button class="operations-text-button" type="button" data-operations-toast="Filters reset">Reset filters</button></div>
            <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr>@foreach ($columns as $column)<th>{{ $column['label'] }}</th>@endforeach<th>Actions</th></tr></thead><tbody>@foreach ($rows as $row)<tr data-operations-row data-search="{{ strtolower(implode(' ', $row)) }}" data-status="{{ strtolower($row['status']) }}">@foreach ($columns as $column)<td>@if ($column['key'] === 'status')<x-ui.badge :status="$row['tone']">{{ $row['status'] }}</x-ui.badge>@elseif ($loop->first)<strong>{{ $row[$column['key']] ?? '—' }}</strong>@else{{ $row[$column['key']] ?? '—' }}@endif</td>@endforeach<td><div class="operations-row-actions"><button class="operations-row-button" type="button" data-operations-toast="Record opened">View</button><button class="operations-row-button" type="button" data-operations-toast="Edit mode opened">Edit</button><button class="operations-row-button operations-row-button--icon" type="button" data-operations-toast="More actions opened" aria-label="More actions">•••</button></div></td></tr>@endforeach</tbody></table><div class="operations-empty" data-operations-empty hidden><strong>No records found</strong><span>Try another search or status filter.</span></div></div>
            <div class="operations-list-footer"><span>Showing <b data-operations-footer-count>{{ count($rows) }}</b> of {{ count($rows) }} records</span><div><button class="operations-page-button" type="button" disabled>‹</button><button class="operations-page-button is-current" type="button">1</button><button class="operations-page-button" type="button" disabled>›</button></div></div>
        </section>
    @endif
</div>
