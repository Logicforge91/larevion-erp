@extends('layouts.edunexa')

@section('title', 'Student report')
@section('module-class')
erp-2026 school-admin-portal student-module
@endsection
@section('content')
<main class="content school-admin-content student-content" id="main-content" tabindex="-1">
    <div class="student-breadcrumbs"><a href="{{ route('school-admin.students.index') }}">Students</a><span>/</span><a href="{{ route('school-admin.students.show', ['admissionNumber' => $student->admission_number]) }}">{{ $student->full_name }}</a><span>/</span><strong>{{ $result->exam?->name ?: 'Report' }}</strong></div>
    <section class="page-heading student-page-heading"><div><div class="eyebrow"><i></i> Published result</div><h1>{{ $result->exam?->name ?: 'Student report' }}</h1><p>{{ $student->full_name }} · {{ $student->admission_number }}</p></div><div class="heading-actions"><a class="btn btn-quiet" href="{{ route('school-admin.students.show', ['admissionNumber' => $student->admission_number]) }}">Back to profile</a><a class="btn btn-primary" href="{{ route('school-admin.students.report-card.download', ['admissionNumber' => $student->admission_number]) }}">Download report card</a></div></section>

    <section class="student-profile-panel is-active">
        <div class="student-panel-heading"><div><p class="eyebrow">Assessment result</p><h2>{{ $result->exam?->name ?: 'Published result' }}</h2><p>Published {{ $result->published_at?->format('d M Y') ?: 'date unavailable' }}</p></div><x-ui.badge status="approved">Published</x-ui.badge></div>
        <div class="student-summary-grid"><div><span>Total marks</span><strong>{{ $result->total_marks ?? '—' }} / {{ $result->maximum_marks ?? '—' }}</strong><small>Overall score</small></div><div><span>Percentage</span><strong>{{ $result->percentage !== null ? $result->percentage.'%' : '—' }}</strong><small>Calculated result</small></div><div><span>Grade</span><strong>{{ $result->grade ?: '—' }}</strong><small>Academic grade</small></div><div><span>GPA</span><strong>{{ $result->gpa ?: '—' }}</strong><small>Grade point average</small></div></div>
        <div class="student-inner-card student-history-card"><h3>Subject results</h3><div class="student-history-table"><div><span>Subject</span><span>Marks</span><span>Percentage</span><span>Grade</span></div>@forelse ($result->items as $item)<div><strong>{{ $item->subject?->name ?: 'Subject' }}</strong><strong>{{ $item->marks ?? '—' }} / {{ $item->maximum_marks ?? '—' }}</strong><span>{{ $item->percentage !== null ? $item->percentage.'%' : '—' }}</span><x-ui.badge status="{{ $item->result_status === 'pass' ? 'approved' : ($item->result_status === 'fail' ? 'pending' : 'information') }}">{{ $item->grade ?: ucfirst((string) $item->result_status) }}</x-ui.badge></div>@empty<div class="listing-empty"><strong>No subject results</strong><span>This published result has no subject breakdown.</span></div>@endforelse</div></div>
    </section>
</main>
@endsection
