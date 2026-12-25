@extends('layouts.edunexa')

@section('title', 'Student timetable')
@section('module-class')
erp-2026 school-admin-portal student-module
@endsection
@section('content')
@php($dayLabels = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'])
<main class="content school-admin-content student-content" id="main-content" tabindex="-1">
    <div class="student-breadcrumbs"><a href="{{ route('school-admin.students.index') }}">Students</a><span>/</span><a href="{{ route('school-admin.students.show', ['admissionNumber' => $student->admission_number]) }}">{{ $student->full_name }}</a><span>/</span><strong>Timetable</strong></div>
    <section class="page-heading student-page-heading"><div><div class="eyebrow"><i></i> Academic schedule</div><h1>{{ $student->full_name }}'s timetable</h1><p>{{ $student->admission_number }} · {{ $student->class_name ?: 'Unassigned class' }}{{ $student->section ? ' · '.$student->section : '' }} · {{ $academicYear?->name ?: 'No academic year configured' }}</p></div><div class="heading-actions"><a class="btn btn-quiet" href="{{ route('school-admin.students.show', ['admissionNumber' => $student->admission_number]) }}">Back to profile</a></div></section>

    <section class="student-profile-panel is-active">
        <div class="student-panel-heading"><div><p class="eyebrow">Published schedule</p><h2>{{ $timetable?->name ?: 'No published timetable' }}</h2><p>{{ $timetable?->published_at?->format('d M Y') ? 'Published '.$timetable->published_at->format('d M Y') : 'A published timetable is required for this class.' }}</p></div>@if ($timetable)<x-ui.badge status="approved">Published</x-ui.badge>@endif</div>
        <div class="student-history-table"><div><span>Day</span><span>Period</span><span>Subject</span><span>Teacher</span><span>Room</span></div>@forelse ($entries as $entry)<div><strong>{{ $dayLabels[$entry->day_of_week] ?? 'Day '.$entry->day_of_week }}</strong><span>{{ $entry->period?->name ?: 'Period '.$entry->period?->period_number }} · {{ substr((string) $entry->period?->starts_at, 0, 5) }}–{{ substr((string) $entry->period?->ends_at, 0, 5) }}</span><strong>{{ $entry->subject?->name ?: 'Lesson' }}</strong><span>{{ $entry->teacher?->name ?: '—' }}</span><span>{{ $entry->classroom?->name ?: '—' }}</span></div>@empty<div class="listing-empty"><strong>No timetable entries</strong><span>Publish a timetable for the student's current class and section to display it here.</span></div>@endforelse</div>
    </section>
</main>
@endsection
