@extends('layouts.edunexa')

@section('title', 'My assignments')

@section('content')
    <main class="operations-page">
        <div class="operations-breadcrumbs"><a href="{{ route('student.screen', ['screen' => 'courses']) }}">My courses</a><span>/</span><strong>Assignments</strong></div>
        @if (session('status'))<div class="dashboard-config-status" role="status">{{ session('status') }}</div>@endif
        <section class="module-card"><div class="module-card__heading"><div><span class="eyebrow">Learning workspace</span><h1>My assignments</h1><p>Review published work, submit your response and track feedback.</p></div></div></section>
        <section class="module-card">
            <form method="GET" class="operations-filter-form" action="{{ route('student.lms.assignments.index') }}">
                <label class="operations-field"><span>Search</span><input name="search" value="{{ request('search') }}" placeholder="Search assignments"></label>
                <label class="operations-field"><span>Type</span><select name="assignment_type"><option value="">All types</option>@foreach (['homework', 'project', 'classwork'] as $type)<option value="{{ $type }}" @selected(request('assignment_type') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></label>
                <button class="ui-button ui-button--outline" type="submit">Apply filters</button>
            </form>
            <div class="operations-table-wrap"><table class="data-table"><thead><tr><th>Assignment</th><th>Subject / class</th><th>Due</th><th>Status</th><th></th></tr></thead><tbody>
                @forelse ($assignments as $assignment)
                    <tr><td><strong>{{ $assignment->title }}</strong><small>{{ ucfirst($assignment->assignment_type) }}</small></td><td>{{ $assignment->subject?->name ?: '—' }}<small>{{ $assignment->academicClass?->name ?: '—' }}{{ $assignment->academicSection ? ' · '.$assignment->academicSection->name : '' }}</small></td><td>{{ $assignment->due_at?->format('d M Y H:i') ?: '—' }}</td><td><x-ui.badge :status="$assignment->workflow_status ?? $assignment->status">{{ ucfirst(str_replace('_', ' ', $assignment->workflow_status ?? $assignment->status)) }}</x-ui.badge></td><td><a class="operations-row-button" href="{{ route('student.lms.assignments.show', ['assignment' => $assignment->id]) }}">Open assignment</a></td></tr>
                @empty
                    <tr><td colspan="5"><div class="operations-empty"><strong>No assignments found</strong><span>Published assignments for your class will appear here.</span></div></td></tr>
                @endforelse
            </tbody></table></div>
            @if ($assignments->hasPages())<div class="operations-pagination">{{ $assignments->withQueryString()->links() }}</div>@endif
        </section>
    </main>
@endsection
