@extends('layouts.edunexa')

@section('title', $screen === 'preview' ? 'Report preview' : ($screen === 'export' ? 'Report exports' : $definition['title']))

@section('module-class', 'erp-2026 school-admin-portal reports-module')

@section('content')
<main class="operations-wrapper reports-page">
    <div class="operations-breadcrumbs">
        <a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a>
        <span>/</span><strong>Reports</strong>
    </div>

    @if (session('status'))
        <div class="vendor-success-notice" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <x-ui.error-summary class="vendor-error-notice" />
    @endif

    <section class="operations-header">
        <div>
            <span class="operations-eyebrow">Live school data</span>
            <h1>{{ $screen === 'preview' ? 'Report preview' : ($screen === 'export' ? 'PDF and Excel exports' : $definition['title']) }}</h1>
            <p>{{ $screen === 'preview' ? 'Compare the current totals before opening a detailed report.' : ($screen === 'export' ? 'Download filtered reports or schedule recurring exports.' : $definition['description']) }}</p>
        </div>
        @if ($screen !== 'preview' && $screen !== 'export')
            <div class="operations-header-actions">
                <a class="ui-button ui-button--outline" href="{{ route('school-admin.reports.export', ['screen' => $screen, 'format' => 'pdf'] + request()->query()) }}">PDF</a>
                <a class="ui-button ui-button--primary" href="{{ route('school-admin.reports.export', ['screen' => $screen, 'format' => 'excel'] + request()->query()) }}">Excel</a>
            </div>
        @endif
    </section>

    <section class="module-card operations-form-card">
        <div class="module-card__heading"><div><span class="operations-eyebrow">Filters</span><h2>Scope this report</h2><p>Every query is restricted to {{ $school->name }} and the selected filters.</p></div></div>
        <form class="operations-form" method="GET" action="{{ route('school-admin.reports.screen', ['screen' => $screen]) }}">
            <div class="operations-field-grid">
                <label class="operations-field"><span>From</span><input type="date" name="date_from" value="{{ $filters['date_from'] }}"></label>
                <label class="operations-field"><span>To</span><input type="date" name="date_to" value="{{ $filters['date_to'] }}"></label>
                <label class="operations-field"><span>Branch</span><select name="branch_id"><option value="">All branches</option>@foreach(($filterOptions['branches'] ?? []) as $branch)<option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>@endforeach</select></label>
                <label class="operations-field"><span>Academic year</span><select name="academic_year_id"><option value="">All years</option>@foreach(($filterOptions['academicYears'] ?? []) as $year)<option value="{{ $year->id }}" @selected((string) request('academic_year_id') === (string) $year->id)>{{ $year->name }}</option>@endforeach</select></label>
                <label class="operations-field"><span>Class</span><select name="class_name"><option value="">All classes</option>@foreach(($filterOptions['academicClasses'] ?? []) as $class)<option value="{{ $class->name }}" @selected(request('class_name') === $class->name)>{{ $class->name }}</option>@endforeach</select></label>
                <label class="operations-field"><span>Section</span><select name="section"><option value="">All sections</option>@foreach(($filterOptions['sections'] ?? []) as $section)<option value="{{ $section->name }}" @selected(request('section') === $section->name)>{{ $section->name }}</option>@endforeach</select></label>
                <label class="operations-field"><span>Status</span><select name="status"><option value="">All statuses</option>@foreach(($filterOptions['statuses'] ?? []) as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
                <label class="operations-field"><span>Search</span><input name="search" value="{{ request('search') }}" placeholder="Student, order, SKU or vendor"></label>
            </div>
            <div class="operations-form-footer"><span>Results are capped at 500 on-screen rows; larger exports are queued.</span><button class="ui-button ui-button--primary" type="submit">Apply filters</button></div>
        </form>
    </section>

    @if ($screen === 'preview')
        <section class="operations-stat-grid" aria-label="Report totals">
            @foreach ($cards as $card)
                <a class="operations-stat-card" href="{{ route('school-admin.reports.screen', ['screen' => $card['screen']] + request()->query()) }}">
                    <strong>{{ number_format($card['total']) }}</strong><span>{{ $card['title'] }}</span><small>{{ $card['description'] }}</small>
                </a>
            @endforeach
        </section>
    @elseif ($screen === 'export')
        <section class="operations-list-card module-card">
            <div class="module-card__heading"><div><span class="operations-eyebrow">Available reports</span><h2>Export a report</h2><p>Excel downloads are Excel-compatible workbooks and PDF downloads are generated server-side.</p></div></div>
            <div class="operations-settings-grid">
                @foreach ($definitions as $key => $item)
                    <article class="module-card operations-settings-card">
                        <span class="operations-eyebrow">{{ $key }}</span><strong>{{ $item['title'] }}</strong><small>{{ $item['description'] }}</small>
                        <div class="operations-row-actions">
                            <a class="operations-row-button" href="{{ route('school-admin.reports.export', ['screen' => $key, 'format' => 'pdf'] + request()->query()) }}">PDF</a>
                            <a class="operations-row-button" href="{{ route('school-admin.reports.export', ['screen' => $key, 'format' => 'excel'] + request()->query()) }}">Excel</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="module-card operations-form-card" id="schedule-report">
            <div class="module-card__heading"><div><span class="operations-eyebrow">Automation</span><h2>Schedule an export</h2><p>Scheduled exports are queued by the application scheduler and remain tenant-scoped.</p></div></div>
            <form class="operations-form" method="POST" action="{{ route('school-admin.reports.schedules.store') }}">
                @csrf
                <div class="operations-field-grid">
                    <label class="operations-field"><span>Report</span><select name="screen" required>@foreach($definitions as $key => $item)<option value="{{ $key }}" @selected(request('screen') === $key)>{{ $item['title'] }}</option>@endforeach</select></label>
                    <label class="operations-field"><span>Format</span><select name="format"><option value="excel">Excel</option><option value="pdf">PDF</option></select></label>
                    <label class="operations-field"><span>Frequency</span><select name="frequency"><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option></select></label>
                    <label class="operations-field"><span>First run</span><input type="datetime-local" name="next_run_at" value="{{ now()->addDay()->format('Y-m-d\TH:i') }}" required></label>
                    <label class="operations-field"><span>Notification email (optional)</span><input type="email" name="email" placeholder="reports@example.com"></label>
                </div>
                <input type="hidden" name="date_from" value="{{ $filters['date_from'] }}"><input type="hidden" name="date_to" value="{{ $filters['date_to'] }}">
                <input type="hidden" name="branch_id" value="{{ $filters['branch_id'] }}"><input type="hidden" name="academic_year_id" value="{{ $filters['academic_year_id'] }}"><input type="hidden" name="class_name" value="{{ $filters['class_name'] }}"><input type="hidden" name="section" value="{{ $filters['section'] }}"><input type="hidden" name="status" value="{{ $filters['status'] }}"><input type="hidden" name="search" value="{{ $filters['search'] }}">
                <div class="operations-form-footer"><span>Recipients are stored with the schedule for delivery integration.</span><button class="ui-button ui-button--primary" type="submit">Create schedule</button></div>
            </form>
        </section>
        <section class="module-card operations-list-card">
            <div class="module-card__heading"><div><h2>Existing schedules</h2><p>{{ $schedules->count() }} schedule(s) for this school.</p></div></div>
            <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Report</th><th>Format</th><th>Frequency</th><th>Next run</th><th>Status</th><th>Action</th></tr></thead><tbody>
            @forelse($schedules as $schedule)<tr><td>{{ $definitions[$schedule->screen]['title'] ?? $schedule->screen }}</td><td>{{ strtoupper($schedule->format) }}</td><td>{{ ucfirst($schedule->frequency) }}</td><td>{{ $schedule->next_run_at?->format('d M Y H:i') }}</td><td>{{ $schedule->is_active ? 'Active' : 'Disabled' }}</td><td>@if($schedule->is_active)<form method="POST" action="{{ route('school-admin.reports.schedules.destroy', $schedule) }}">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Disable</button></form>@endif</td></tr>@empty<tr><td colspan="6"><div class="operations-empty"><strong>No scheduled reports</strong><span>Create one above to automate recurring exports.</span></div></td></tr>@endforelse
            </tbody></table></div>
        </section>
    @else
        @php($keys = match($screen) { 'attendance-reports' => ['student', 'admission_number', 'date', 'class', 'section', 'period', 'status', 'remarks'], 'academic-reports' => ['student', 'admission_number', 'class', 'exam', 'academic_year', 'percentage', 'grade', 'status'], 'hr-payroll' => ['period', 'employee_count', 'gross_total', 'deductions_total', 'net_total', 'status', 'paid_at'], 'transport-reports' => ['student', 'admission_number', 'route', 'vehicle', 'stop', 'starts_on', 'ends_on', 'status'], 'inventory-reports' => ['sku', 'name', 'category', 'warehouse', 'on_hand', 'reorder_level', 'unit_cost', 'stock_value', 'status'], 'vendor-reports' => ['order', 'vendor', 'status', 'subtotal', 'commission', 'vendor_total', 'created'], default => [] })
        <section class="module-card operations-list-card">
            <div class="module-card__heading"><div><span class="operations-eyebrow">Query result</span><h2>{{ number_format($total) }} matching rows</h2><p>Showing up to {{ count($rows) }} rows in this preview.</p></div></div>
            <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr>@foreach($definition['columns'] as $column)<th>{{ $column }}</th>@endforeach</tr></thead><tbody>
            @forelse($rows as $row)<tr>@foreach($keys as $key)<td>{{ is_scalar($row[$key] ?? null) && (string) ($row[$key] ?? '') !== '' ? $row[$key] : '—' }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($definition['columns']) }}"><div class="operations-empty"><strong>No matching records</strong><span>Adjust the filters or add domain records to see this report.</span></div></td></tr>@endforelse
            </tbody></table></div>
        </section>
    @endif
</main>
@endsection
