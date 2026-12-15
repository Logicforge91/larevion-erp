@extends('layouts.edunexa')

@section('title', ($dashboardScreen ?? false) ? $workspace['label'].' Â· '.str($screen)->headline() : $workspace['label'].' dashboard')

@php
    $toneMap = [
        'blue' => '#174B80', 'teal' => '#0E827B', 'green' => '#16794B',
        'orange' => '#9A6700', 'amber' => '#9A6700', 'purple' => '#5B4DB8',
        'red' => '#B42318', 'cyan' => '#0E7490', 'pink' => '#BE3455',
    ];
    $moduleItems = collect($nav)->reject(fn ($item) => ($item['route'] ?? null) === 'dashboard')->values();
    $chartData = $payload['trend'] ?? ($payload['schoolsByStatus'] ?? []);
    $chartMax = collect($chartData)->max(fn ($point) => (float) ($point['rate'] ?? $point['count'] ?? 0)) ?: 1;
@endphp
@section('content')
@if ($dashboardScreen ?? false)
@switch($role.'-'.$screen)
@case('parent-applications')
@php $data = $screenData; @endphp
@php
    $isCreate = request()->boolean('create');
    $defaultValues = $data['defaults'] ?? [];
    $builtInFields = ['first_name', 'last_name', 'date_of_birth', 'gender', 'blood_group', 'admission_date', 'class', 'class_name', 'guardian_name', 'guardian_phone', 'guardian_email'];
@endphp

<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Parent Portal</a><i>/</i><strong>Applications</strong></div>
    @if (session('status'))
        <div class="vendor-success-notice" role="status">{{ session('status') }}</div>
    @endif
    <section class="portal-screen-heading">
        <div><span class="portal-eyebrow">{{ $data['school'] }}</span><h1>Class applications</h1><p>{{ $parentScreen['description'] }}</p></div>
        @if (! $isCreate)
            <a class="portal-primary-button" href="{{ route('parent.screen', ['screen' => 'applications', 'create' => 1, 'student_id' => $data['selectedStudentId']]) }}"><svg class="icon icon-sm"><use href="#icon-plus"/></svg>New application</a>
        @endif
    </section>

    @if ($isCreate)
        <section class="portal-panel parent-application-intro">
            <div class="portal-panel-heading"><div><span class="portal-eyebrow">{{ $data['academicYear'] }}</span><h2>Apply for a school place</h2><p>Complete the school-configured form. The admissions team will review your application and every update will appear below.</p></div><a class="portal-outline-button" href="{{ route('parent.screen', ['screen' => 'applications', 'student_id' => $data['selectedStudentId']]) }}">Back to applications</a></div>
            @if (($data['selectedStudent']['name'] ?? 'â€”') !== 'â€”')
                <div class="parent-application-context"><span class="portal-avatar portal-avatar--purple">{{ $data['selectedStudent']['name'] !== 'â€”' ? collect(explode(' ', $data['selectedStudent']['name']))->filter()->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') : 'â€”' }}</span><span><small>Application context</small><strong>{{ $data['selectedStudent']['name'] }}</strong><em>Current record Â· {{ $data['selectedStudent']['class'] }}</em></span></div>
            @endif
        </section>

        <form class="portal-panel portal-form parent-application-form" method="POST" action="{{ route('parent.applications.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="student_id" value="{{ $data['selectedStudentId'] }}">
            @if ($errors->any())
                <div class="vendor-error-notice" role="alert">Please correct the highlighted fields before submitting.</div>
            @endif
            @foreach ($data['formSections'] as $section)
                @if ($section['key'] !== 'review')
                    <fieldset class="parent-application-section">
                        <legend><span class="portal-eyebrow">{{ $section['label'] }}</span><strong>{{ $section['description'] }}</strong></legend>
                        <div class="parent-application-grid">
                            @foreach ($section['fields'] as $field)
                                @if ($field['visible'])
                                    @php
                                        $fieldName = $field['name'];
                                        $errorKey = in_array($fieldName, $builtInFields, true) || $fieldName === 'class' ? ($fieldName === 'class' ? 'class_name' : $fieldName) : 'form_data.'.$fieldName;
                                        $fieldValue = old($fieldName, $defaultValues[$fieldName] ?? '');
                                    @endphp
                                    <label class="parent-application-field {{ ($field['wide'] ?? false) ? 'parent-application-field--wide' : '' }}">
                                        <span>{{ $field['label'] }} @if ($field['required'])<sup>*</sup>@elseif ($field['optional'] ?? false)<em>(optional)</em>@endif</span>
                                        @if ($field['type'] === 'select')
                                            <select name="{{ $fieldName }}" @required($field['required'])>
                                                <option value="">{{ $field['placeholder'] ?? 'Select an option' }}</option>
                                                @foreach ($field['options'] ?? [] as $option)
                                                    <option value="{{ $option }}" @selected((string) $fieldValue === (string) $option)>{{ $option }}</option>
                                                @endforeach
                                            </select>
                                        @elseif ($field['type'] === 'textarea')
                                            <textarea name="{{ $fieldName }}" rows="4" placeholder="{{ $field['placeholder'] ?? '' }}" @required($field['required'])>{{ $fieldValue }}</textarea>
                                        @elseif ($field['type'] === 'file')
                                            <input type="file" name="{{ $fieldName }}" accept=".pdf,.jpg,.jpeg,.png" @required($field['required'])>
                                            <small class="parent-application-help">PDF, JPG or PNG Â· 10 MB maximum</small>
                                        @else
                                            <input type="{{ $field['type'] }}" name="{{ $fieldName }}" value="{{ $fieldValue }}" placeholder="{{ $field['placeholder'] ?? '' }}" @required($field['required'])>
                                        @endif
                                        @error($errorKey)<small class="parent-application-error">{{ $message }}</small>@enderror
                                    </label>
                                @endif
                            @endforeach
                        </div>
                    </fieldset>
                @endif
            @endforeach
            <div class="parent-application-actions"><a class="portal-outline-button" href="{{ route('parent.screen', ['screen' => 'applications', 'student_id' => $data['selectedStudentId']]) }}">Cancel</a><button class="portal-primary-button" type="submit">Submit application <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button></div>
        </form>
    @else
        <section class="portal-panel">
            <div class="portal-panel-heading"><div><span class="portal-eyebrow">Review status</span><h2>Your applications</h2><p>Applications submitted for this parent account and linked student records are shown here.</p></div><span class="portal-count-label">{{ count($data['applications']) }} total</span></div>
            @forelse ($data['applications'] as $application)
                <article class="parent-application-card">
                    <div class="parent-application-card__heading"><span><small>{{ $application['number'] }}</small><strong>{{ $application['name'] }}</strong><em>{{ $application['class'] }} Â· Section {{ $application['section'] }} Â· {{ $application['submittedAt'] }}</em></span><em class="portal-status portal-status--{{ $application['tone'] }}">{{ $application['status'] }}</em></div>
                    <div class="parent-application-timeline">
                        @forelse ($application['timeline'] as $event)
                            <div><span class="parent-application-timeline__marker"><svg class="icon icon-sm"><use href="#icon-check"/></svg></span><span><strong>{{ $event['title'] }}</strong><small>{{ $event['date'] }}</small><p>{{ $event['copy'] }}</p></span></div>
                        @empty
                            <div class="portal-empty-state"><strong>No timeline events</strong><span>Application activity will appear after submission.</span></div>
                        @endforelse
                    </div>
                </article>
            @empty
                <div class="portal-empty-state"><strong>No applications yet</strong><span>Start a new class application to begin the school review process.</span><a class="portal-primary-button" href="{{ route('parent.screen', ['screen' => 'applications', 'create' => 1, 'student_id' => $data['selectedStudentId']]) }}">Start application</a></div>
            @endforelse
        </section>
    @endif
</section>
@break
@case('parent-attendance')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Parent Portal</a><i>/</i><strong>Attendance</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">{{ $data['month'] }}</span><h1>Attendance</h1><p>{{ $parentScreen['description'] }}</p></div></section>
    <section class="portal-stat-grid portal-stat-grid--parent"><article class="portal-stat-card"><span class="portal-stat-icon portal-stat-icon--purple"><svg class="icon icon-sm"><use href="#icon-chart"/></svg></span><span><strong>{{ $data['percentage'] }}</strong><b>Attendance</b><small>{{ $data['month'] }}</small></span></article><article class="portal-stat-card"><span class="portal-stat-icon portal-stat-icon--green"><svg class="icon icon-sm"><use href="#icon-check"/></svg></span><span><strong>{{ $data['present'] }}</strong><b>Present days</b><small>{{ $data['month'] }}</small></span></article><article class="portal-stat-card"><span class="portal-stat-icon portal-stat-icon--orange"><svg class="icon icon-sm"><use href="#icon-calendar"/></svg></span><span><strong>{{ $data['leave'] }}</strong><b>Leave days</b><small>{{ $data['month'] }}</small></span></article><article class="portal-stat-card"><span class="portal-stat-icon portal-stat-icon--blue"><svg class="icon icon-sm"><use href="#icon-warning"/></svg></span><span><strong>{{ $data['absent'] }}</strong><b>Absent days</b><small>{{ $data['month'] }}</small></span></article></section>
    @php $month = now()->startOfMonth(); @endphp
    <section class="portal-detail-grid portal-attendance-layout"><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Monthly view</span><h2>{{ $data['month'] }}</h2></div><span class="portal-calendar-month">{{ $data['percentage'] }} attendance</span></div><div class="portal-calendar"><div class="portal-calendar-weekdays">@foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day)<span>{{ $day }}</span>@endforeach</div><div class="portal-calendar-days">@for($blank = 1; $blank < $month->dayOfWeekIso; $blank++)<span class="is-empty"></span>@endfor @for($day = 1; $day <= $month->daysInMonth; $day++)<span class="portal-calendar-day portal-calendar-day--{{ $data['statusMap'][$day] ?? 'present' }}" title="{{ ucfirst($data['statusMap'][$day] ?? 'present') }}">{{ $day }}</span>@endfor</div></div><div class="portal-calendar-legend"><span><i class="is-present"></i>Present</span><span><i class="is-absent"></i>Absent</span><span><i class="is-leave"></i>Leave</span></div></article><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">History</span><h2>Absence history</h2></div></div><div class="portal-absence-list">@forelse ($data['history'] as $item)<div><span class="portal-absence-icon portal-stat-icon--{{ $item['tone'] }}"><svg class="icon icon-sm"><use href="#icon-calendar"/></svg></span><span><strong>{{ $item['date'] }} Â· {{ $item['period'] }}</strong><small>{{ $item['reason'] }}</small></span><em class="portal-status portal-status--{{ $item['tone'] }}">{{ $item['status'] }}</em></div>@empty<div class="portal-empty-state"><strong>No absences recorded</strong><span>Attendance exceptions will appear here.</span></div>@endforelse</div></article></section>
</section>
@break
@case('parent-child-profile')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Parent Portal</a><i>/</i><strong>{{ $parentScreen['title'] }}</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Student information</span><h1>Child profile</h1><p>{{ $parentScreen['description'] }}</p></div></section>
    <section class="portal-profile-hero"><span class="portal-profile-hero__avatar">{{ $portal['child']['initials'] }}</span><span><small>Selected child</small><h2>{{ $data['student']['name'] }}</h2><p>{{ $data['student']['class'] }} Â· Section {{ $data['student']['section'] }} Â· Roll no. {{ $data['student']['roll'] }}</p></span><span class="portal-identity-status"><i></i>{{ $data['student']['status'] }}</span></section>
    <section class="portal-detail-grid"><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Academic record</span><h2>Academic information</h2></div></div><div class="portal-info-grid">@foreach ([['label' => 'Admission number', 'value' => $data['student']['admission']], ['label' => 'Academic year', 'value' => $data['student']['academicYear']], ['label' => 'Class', 'value' => $data['student']['class']], ['label' => 'Section', 'value' => $data['student']['section']], ['label' => 'Roll number', 'value' => $data['student']['roll']], ['label' => 'Class teacher', 'value' => $data['student']['classTeacher']]] as $item)<div><small>{{ $item['label'] }}</small><strong>{{ $item['value'] }}</strong></div>@endforeach</div></article><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">School record</span><h2>School information</h2></div></div><div class="portal-info-list"><div><span class="portal-info-icon portal-stat-icon--blue"><svg class="icon icon-sm"><use href="#icon-school"/></svg></span><span><small>School</small><strong>{{ $data['student']['school'] }}</strong></span></div><div><span class="portal-info-icon portal-stat-icon--purple"><svg class="icon icon-sm"><use href="#icon-branch"/></svg></span><span><small>Branch</small><strong>{{ $data['student']['branch'] }}</strong></span></div><div><span class="portal-info-icon portal-stat-icon--green"><svg class="icon icon-sm"><use href="#icon-calendar"/></svg></span><span><small>Admission date</small><strong>{{ $data['student']['admissionDate'] }}</strong></span></div><div><span class="portal-info-icon portal-stat-icon--orange"><svg class="icon icon-sm"><use href="#icon-users"/></svg></span><span><small>Primary guardian</small><strong>{{ $data['student']['guardian'] }}</strong></span></div></div></article></section>
    <section class="portal-panel portal-personal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Personal information</span><h2>Student details</h2></div></div><div class="portal-info-grid">@foreach ([['label' => 'Date of birth', 'value' => $data['student']['dateOfBirth']], ['label' => 'Gender', 'value' => $data['student']['gender']], ['label' => 'Blood group', 'value' => $data['student']['bloodGroup']], ['label' => 'Account status', 'value' => $data['student']['status']]] as $item)<div><small>{{ $item['label'] }}</small><strong>{{ $item['value'] }}</strong></div>@endforeach</div></section>
</section>
@break
@case('parent-communication')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Parent Portal</a><i>/</i><strong>Communication</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">{{ $portal['school'] }}</span><h1>Communication</h1><p>{{ $parentScreen['description'] }}</p></div></section>
    <section class="portal-section portal-section--first"><div class="portal-section-heading"><div><span class="portal-eyebrow">School notices</span><h2>Latest announcements</h2></div></div><div class="portal-notice-grid">@forelse ($data['notices'] as $notice)<article class="portal-notice-card portal-notice-card--{{ $notice['tone'] }}"><span><svg class="icon icon-sm"><use href="#icon-bell"/></svg></span><small>{{ $notice['date'] }}</small><h2>{{ $notice['title'] }}</h2><p>{{ $notice['copy'] }}</p></article>@empty<div class="portal-empty-state"><strong>No notices published</strong><span>School announcements will appear here.</span></div>@endforelse</div></section>
    <section class="portal-detail-grid"><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Inbox</span><h2>Messages</h2></div></div><div class="portal-message-list">@forelse ($data['messages'] as $message)<div class="{{ $message['unread'] ? 'is-unread' : '' }}"><span class="portal-message-avatar">{{ collect(explode(' ', $message['from']))->map(fn ($word) => strtoupper(substr($word, 0, 1)))->take(2)->join('') }}</span><span><strong>{{ $message['from'] }}</strong><small>{{ $message['role'] }} Â· {{ $message['subject'] }}</small></span><em>{{ $message['time'] }}</em></div>@empty<div class="portal-empty-state"><strong>No messages found</strong><span>Messages from authorized school staff will appear here.</span></div>@endforelse</div></article><article class="portal-panel portal-meeting-card"><span class="portal-help-panel__icon"><svg class="icon"><use href="#icon-users"/></svg></span><span class="portal-eyebrow">Teacher meetings</span><h2>Book a meeting</h2><p>Reserve time with the selected childâ€™s class teacher.</p><strong>{{ $data['meeting']['date'] }} Â· {{ $data['meeting']['time'] }}</strong><small>{{ $data['meeting']['teacher'] }} Â· {{ $data['meeting']['status'] }}</small></article></section>
</section>
@break
@case('parent-examination')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Parent Portal</a><i>/</i><strong>Examination</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">{{ $parentData['student']['academicYear'] }}</span><h1>Examination</h1><p>{{ $parentScreen['description'] }}</p></div></section>
    <section class="portal-exam-highlight"><span class="portal-exam-highlight__icon"><svg class="icon"><use href="#icon-calendar"/></svg></span><span><small>Next assessment</small><h2>{{ $data['nextExam']['name'] }}</h2><p>{{ $data['nextExam']['date'] }} Â· {{ $data['nextExam']['days'] }}</p></span></section>
    <section class="portal-detail-grid"><article class="portal-panel portal-table-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Upcoming assessments</span><h2>Exam schedule</h2></div></div><div class="portal-table-wrap">@if (count($data['schedule']))<table class="portal-table"><thead><tr><th>Date</th><th>Subject</th><th>Time</th><th>Room</th></tr></thead><tbody>@foreach ($data['schedule'] as $exam)<tr><td><strong>{{ $exam['date'] }}</strong><small>{{ $exam['day'] }}</small></td><td>{{ $exam['subject'] }}</td><td>{{ $exam['time'] }}</td><td>{{ $exam['room'] }}</td></tr>@endforeach</tbody></table>@else<div class="portal-empty-state"><strong>No exams scheduled</strong><span>Published examination dates will appear here.</span></div>@endif</div></article><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Latest results</span><h2>Subject marks</h2></div><span class="portal-grade-pill">{{ count($data['marks']) ? 'Available' : 'â€”' }}</span></div><div class="portal-marks-list">@forelse ($data['marks'] as $mark)<div><span><strong>{{ $mark['subject'] }}</strong><small>{{ $mark['score'] }} score</small></span><em class="portal-grade-pill portal-grade-pill--{{ $mark['tone'] }}">{{ $mark['grade'] }}</em></div>@empty<div class="portal-empty-state"><strong>No results published</strong><span>Published marks and feedback will appear here.</span></div>@endforelse</div></article></section>
    <section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Published documents</span><h2>Report cards</h2></div></div><div class="portal-document-grid">@forelse ($data['reportCards'] as $card)<article><span class="portal-document-icon"><svg class="icon icon-sm"><use href="#icon-report"/></svg></span><span><strong>{{ $card['name'] }}</strong><small>{{ $card['date'] }} Â· {{ $card['size'] }}</small></span><em>{{ $card['grade'] }}</em>@if ($card['url'])<a class="portal-row-button" href="{{ $card['url'] }}" target="_blank" rel="noopener" aria-label="Open {{ $card['name'] }}"><svg class="icon icon-sm"><use href="#icon-download"/></svg></a>@endif</article>@empty<div class="portal-empty-state"><strong>No report cards available</strong><span>Published report cards will appear here.</span></div>@endforelse</div></section>
</section>
@break
@case('parent-fees')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Parent Portal</a><i>/</i><strong>Fees</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Student account Â· {{ $parentData['student']['admission'] }}</span><h1>Fees</h1><p>{{ $parentScreen['description'] }}</p></div></section>
    <section class="portal-stat-grid portal-stat-grid--student">@foreach ($data['summary'] as $item)<article class="portal-stat-card"><span class="portal-stat-icon portal-stat-icon--{{ $item['tone'] }}"><svg class="icon icon-sm"><use href="#icon-{{ $item['icon'] }}"/></svg></span><span><strong>{{ $item['value'] }}</strong><b>{{ $item['label'] }}</b><small>{{ $item['hint'] }}</small></span></article>@endforeach</section>
    <section class="portal-panel portal-table-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Pending invoices</span><h2>Fee invoices</h2></div></div><div class="portal-table-wrap">@if (count($data['invoices']))<table class="portal-table"><thead><tr><th>Invoice</th><th>Description</th><th>Issued</th><th>Amount</th><th>Balance</th><th>Status</th><th></th></tr></thead><tbody>@foreach ($data['invoices'] as $invoice)<tr><td><strong>{{ $invoice['number'] }}</strong></td><td>{{ $invoice['title'] }}</td><td>{{ $invoice['date'] }}</td><td><strong>{{ $invoice['amount'] }}</strong></td><td><strong>{{ $invoice['balance'] }}</strong></td><td><em class="portal-status portal-status--{{ $invoice['tone'] }}">{{ $invoice['status'] }}</em></td><td></td></tr>@endforeach</tbody></table>@else<div class="portal-empty-state"><strong>No fee invoices</strong><span>New invoices and outstanding balances will appear here.</span></div>@endif</div></section>
    <section class="portal-panel portal-table-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Payment history</span><h2>Receipts</h2></div></div><div class="portal-receipt-list">@forelse ($data['receipts'] as $receipt)<div><span class="portal-receipt-icon"><svg class="icon icon-sm"><use href="#icon-check"/></svg></span><span><strong>{{ $receipt['number'] }}</strong><small>{{ $receipt['description'] }} Â· {{ $receipt['date'] }}</small></span><strong>{{ $receipt['amount'] }}</strong></div>@empty<div class="portal-empty-state"><strong>No receipts available</strong><span>Recorded payments and downloadable receipts will appear here.</span></div>@endforelse</div></section>
</section>
@break
@case('parent-homework')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Parent Portal</a><i>/</i><strong>Homework</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">{{ $parentData['student']['name'] }} Â· {{ $parentData['student']['class'] }}-{{ $parentData['student']['section'] }}</span><h1>Homework</h1><p>{{ $parentScreen['description'] }}</p></div></section>
    <section class="portal-stat-grid portal-stat-grid--student">@foreach ($data['summary'] as $item)<article class="portal-stat-card"><span class="portal-stat-icon portal-stat-icon--{{ $item['tone'] }}"><svg class="icon icon-sm"><use href="#icon-{{ $item['icon'] }}"/></svg></span><span><strong>{{ $item['value'] }}</strong><b>{{ $item['label'] }}</b><small>{{ $item['hint'] }}</small></span></article>@endforeach</section>
    @php $subjects = collect($data['assignments'])->pluck('subject')->filter()->unique(); @endphp
    <section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Assignments</span><h2>Homework tracker</h2></div><select class="portal-select"><option>All subjects</option>@foreach ($subjects as $subject)<option>{{ $subject }}</option>@endforeach</select></div><div class="portal-assignment-list">@forelse ($data['assignments'] as $assignment)<article><span class="portal-assignment-icon portal-stat-icon--{{ $assignment['tone'] }}"><svg class="icon icon-sm"><use href="#icon-book"/></svg></span><span><small>{{ $assignment['subject'] }}</small><strong>{{ $assignment['title'] }}</strong><em>{{ $assignment['due'] }}</em></span><span class="portal-assignment-progress"><i></i></span><em class="portal-status portal-status--{{ $assignment['tone'] }}">{{ $assignment['status'] }}</em></article>@empty<div class="portal-empty-state"><strong>No homework assigned</strong><span>New assignments will appear here when posted by the teacher.</span></div>@endforelse</div></section>
</section>
@break
@case('parent-leave')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Parent Portal</a><i>/</i><strong>Leave</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Student attendance</span><h1>Leave</h1><p>{{ $parentScreen['description'] }}</p></div><span class="portal-balance-chip"><strong>{{ $data['balance'] }}</strong><small>Available this year</small></span></section>
    <section class="portal-detail-grid"><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">New request</span><h2>Apply for leave</h2></div></div>@php extract(['types' => ['Medical leave', 'Family leave', 'Personal leave']]); @endphp
<form class="portal-form" action="{{ url('/api/v1/attendance/leaves') }}" method="post" id="leave-request">
    @csrf
    @if ($role === 'parent')
        <input type="hidden" name="student_id" value="{{ $selectedStudentId }}">
    @else
        <input type="hidden" name="employee_id" value="{{ $user->getKey() }}">
    @endif
    <label>Leave type<select name="leave_type">@foreach ($types as $type)<option>{{ $type }}</option>@endforeach</select></label>
    <label>From date<input type="date" name="starts_on" required></label>
    <label>To date<input type="date" name="ends_on" required></label>
    <label>Reason<textarea name="reason" rows="3" maxlength="2000" required></textarea></label>
    <button class="portal-primary-button" @disabled($role === 'parent' && ! $selectedStudentId)>Submit request</button>
    <p role="status" aria-live="polite"></p>
</form>
<script>
    document.getElementById('leave-request').addEventListener('submit', async function (event) {
        event.preventDefault();
        const button = this.querySelector('button');
        const status = this.querySelector('[role="status"]');
        if (button.disabled) return;
        button.disabled = true;
        try {
            const headers = {Accept: 'application/json'};
            const token = document.querySelector('meta[name="api-token"]').content;
            if (token) headers.Authorization = 'Bearer ' + token;
            const response = await fetch(this.action, {method: 'POST', headers, body: new FormData(this)});
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Request failed.');
            this.reset();
            window.location.reload();
        } catch (error) {
            status.textContent = error.message;
            button.disabled = false;
        }
    });
</script>
</article><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Review process</span><h2>How approval works</h2></div></div><div class="portal-step-list"><div><b>1</b><span><strong>Request submitted</strong><small>The class teacher receives your request.</small></span></div><div><b>2</b><span><strong>Teacher review</strong><small>Attendance and dates are checked.</small></span></div><div><b>3</b><span><strong>School approval</strong><small>You receive a notification with the decision.</small></span></div></div></article></section>
    <section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Request history</span><h2>Leave applications</h2></div></div><div class="portal-request-list">@forelse ($data['requests'] as $request)<div><span><strong>{{ $request['type'] }}</strong><small>{{ $request['dates'] }} Â· {{ $request['reason'] }}</small></span><em class="portal-status portal-status--{{ $request['tone'] }}">{{ $request['status'] }}</em></div>@empty<div class="portal-empty-state"><strong>No leave requests</strong><span>Submitted requests and approval status will appear here.</span></div>@endforelse</div></section>
</section>
@break
@case('parent-marketplace')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Parent Portal</a><i>/</i><strong>Marketplace</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">School Store</span><h1>Marketplace</h1><p>{{ $parentScreen['description'] }}</p></div><a class="portal-primary-button" href="{{ route('marketplace.home') }}">Browse store <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></section>
    <section class="portal-marketplace-cart"><span class="portal-marketplace-cart__icon"><svg class="icon"><use href="#icon-store"/></svg></span><span><small>Your cart</small><strong>{{ $data['cartCount'] }}</strong></span><span><small>Cart total</small><strong>{{ $data['cartTotal'] }}</strong></span><a class="portal-outline-button" href="{{ route('marketplace.screen', ['screen' => 'cart']) }}">View cart <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></section>
    <section class="portal-section"><div class="portal-section-heading"><div><span class="portal-eyebrow">School catalogue</span><h2>School essentials</h2></div><a class="portal-text-button" href="{{ route('marketplace.screen', ['screen' => 'products']) }}">View all products <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></div><div class="portal-marketplace-product-grid">@forelse ($data['products'] as $product)<article><div class="portal-marketplace-product-art portal-marketplace-product-art--{{ $product['tone'] }}"><svg class="icon"><use href="#icon-{{ $product['tone'] === 'green' ? 'report' : ($product['tone'] === 'blue' ? 'users' : 'book') }}"/></svg></div><span><small>{{ $product['detail'] }}</small><strong>{{ $product['name'] }}</strong><b>{{ $product['price'] }}</b></span></article>@empty<div class="portal-empty-state"><strong>No products available</strong><span>Approved school catalogue products will appear here.</span></div>@endforelse</div></section>
    <section class="portal-order-shortcut"><span><small>Latest order</small><strong>{{ $data['order'] }}</strong><em>{{ $data['order'] === 'â€”' ? 'No order history' : 'Order details available' }}</em></span><a class="portal-text-button" href="{{ route('marketplace.screen', ['screen' => 'orders']) }}">View orders <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a><a class="portal-text-button" href="{{ route('marketplace.screen', ['screen' => 'checkout']) }}">Checkout <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></section>
</section>
@break
@case('parent-profile')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Parent Portal</a><i>/</i><strong>Profile</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Account settings</span><h1>Profile</h1><p>{{ $parentScreen['description'] }}</p></div></section>
    <section class="portal-detail-grid"><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Guardian account</span><h2>Contact information</h2></div><span class="portal-verified-pill"><i></i>Verified</span></div><div class="portal-profile-form">@foreach ($data['contact'] as $item)<label><span>{{ $item['label'] }}</span><input type="text" value="{{ $item['value'] }}" {{ $item['label'] === 'Relationship' ? 'disabled' : '' }}></label>@endforeach</div></article><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Stay informed</span><h2>Notification preferences</h2></div></div><div class="portal-preference-list">@foreach ($data['preferences'] as $preference)<label><span><strong>{{ $preference['label'] }}</strong><small>{{ $preference['hint'] }}</small></span><input type="checkbox" {{ $preference['enabled'] ? 'checked' : '' }}><i></i></label>@endforeach</div></article></section>
    <section class="portal-info-strip"><span class="portal-info-strip__icon"><svg class="icon icon-sm"><use href="#icon-check"/></svg></span><span><strong>School-scoped privacy</strong><small>Your contact information is shared only with authorized {{ $portal['school'] }} staff and connected services.</small></span></section>
</section>
@break
@case('parent-transport')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Parent Portal</a><i>/</i><strong>Transport</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Authorized tracking</span><h1>Transport</h1><p>{{ $parentScreen['description'] }}</p></div></section>
    <section class="portal-transport-hero"><div class="portal-transport-map"><span class="portal-map-route"></span><span class="portal-map-stop portal-map-stop--one"></span><span class="portal-map-stop portal-map-stop--two"></span><span class="portal-map-stop portal-map-stop--three"></span><span class="portal-map-bus"><svg class="icon"><use href="#icon-branch"/></svg></span><span class="portal-map-label">{{ $data['route'] }}</span></div><div class="portal-transport-summary"><span class="portal-eyebrow">{{ $data['route'] }}</span><h2>{{ $data['status'] }}</h2><p>{{ $data['lastUpdated'] }}</p><div class="portal-transport-meta"><span><small>Vehicle</small><strong>{{ $data['vehicle'] }}</strong></span><span><small>Driver</small><strong>{{ $data['driver'] }}</strong></span><span><small>Attendant</small><strong>{{ $data['attendant'] }}</strong></span></div></div></section>
    <section class="portal-detail-grid"><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Daily journey</span><h2>Route information</h2></div></div><div class="portal-route-list"><div><span class="portal-route-icon portal-stat-icon--purple"><svg class="icon icon-sm"><use href="#icon-upload"/></svg></span><span><small>Morning pickup</small><strong>{{ $data['pickup'] }}</strong></span></div><div><span class="portal-route-icon portal-stat-icon--green"><svg class="icon icon-sm"><use href="#icon-download"/></svg></span><span><small>Afternoon drop-off</small><strong>{{ $data['dropoff'] }}</strong></span></div></div></article><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Todayâ€™s stops</span><h2>Route timeline</h2></div></div><div class="portal-route-timeline">@forelse ($data['stops'] as $stop)<div class="{{ $loop->index < 2 ? 'is-complete' : ($loop->index === 2 ? 'is-current' : '') }}"><i></i><span><strong>{{ $stop['name'] }}</strong><small>{{ $stop['time'] }} Â· {{ $stop['status'] }}</small></span></div>@empty<div class="portal-empty-state"><strong>No route assigned</strong><span>Authorized transport information will appear here.</span></div>@endforelse</div></article></section>
    <section class="portal-info-strip"><span class="portal-info-strip__icon"><svg class="icon icon-sm"><use href="#icon-check"/></svg></span><span><strong>Authorized tracking</strong><small>Only connected guardians can view this route. Tracking is available during the school journey.</small></span></section>
</section>
@break
@case('student-assignment-submission')
@php $data = $screenData; @endphp
<section>
    @php $assignment = $data['assignment']; @endphp
    @php $canSubmit = filled($assignment['id']) && ! in_array($assignment['status'], ['Evaluated', 'Completed'], true); @endphp
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Student Portal</a><i>/</i><a href="{{ route('student.screen', ['screen' => 'homework']) }}">Homework</a><i>/</i><strong>Assignment submission</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">{{ $assignment['subject'] }} Â· Assignment</span><h1>{{ $assignment['title'] }}</h1><p>{{ $screenMeta['description'] }}</p></div><span class="portal-due-chip"><strong>Due {{ $assignment['due'] }}</strong><small>{{ $assignment['status'] }}</small></span></section>
    <section class="portal-detail-grid"><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Assignment brief</span><h2>Instructions</h2></div><span class="portal-status portal-status--{{ $canSubmit ? 'warning' : 'approved' }}">{{ $assignment['status'] }}</span></div><p class="portal-long-copy">{{ $assignment['instructions'] }}</p>@if (! empty($assignment['materials']))<div class="portal-upload-list">@foreach ($assignment['materials'] as $material)<div><span class="portal-document-icon"><svg class="icon icon-sm"><use href="#icon-report"/></svg></span><span><strong>{{ $material['name'] }}</strong><small>{{ $material['size'] }} Â· {{ $material['status'] }}</small></span></div>@endforeach</div>                @endif @if (! empty($assignment['feedback']))<div class="portal-submission-note"><svg class="icon icon-sm"><use href="#icon-check"/></svg><span><strong>Teacher feedback:</strong> {{ $assignment['feedback'] }}</span></div>@endif<div class="portal-submission-note"><svg class="icon icon-sm"><use href="#icon-info"/></svg><span>Accepted files: PDF, DOCX, JPG or PNG Â· Maximum 10 MB per file</span></div></article><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Submission checklist</span><h2>Ready to submit?</h2></div></div><div class="portal-check-list"><span><i></i>Review your files</span><span><i></i>Add any notes for your teacher</span><span><i></i>Confirm submission before the deadline</span></div></article></section>
    <section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Upload work</span><h2>Files and notes</h2></div><button class="portal-text-button" type="button" data-student-add-file @disabled(! $canSubmit)><svg class="icon icon-sm"><use href="#icon-plus"/></svg>Add file</button></div><form data-student-submission data-assignment-id="{{ $assignment['id'] }}" enctype="multipart/form-data"><input type="file" name="attachments[]" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip" multiple hidden data-student-file-input @disabled(! $canSubmit)><div class="portal-upload-drop" data-student-file-drop role="button" tabindex="0" aria-disabled="{{ $canSubmit ? 'false' : 'true' }}"><span><svg class="icon"><use href="#icon-upload"/></svg></span><strong>Drop files here or choose from your device</strong><small>Upload your completed assignment and supporting images.</small><button class="portal-outline-button" type="button" data-student-add-file @disabled(! $canSubmit)>Choose files</button></div><div class="portal-upload-list" data-student-file-list>@foreach ($data['files'] as $file)<div><span class="portal-document-icon"><svg class="icon icon-sm"><use href="#icon-report"/></svg></span><span><strong>{{ $file['name'] }}</strong><small>{{ $file['size'] }} Â· {{ $file['status'] }}</small></span></div>@endforeach</div><label class="portal-form portal-submission-comment"><span>Comment for your teacher</span><textarea name="content" rows="3" placeholder="Add a note about your submission" @disabled(! $canSubmit)>{{ $assignment['comment'] }}</textarea></label><div class="portal-form-actions"><a class="portal-outline-button" href="{{ route('student.screen', ['screen' => 'homework']) }}">Back to homework</a><button class="portal-primary-button" type="submit" @disabled(! $canSubmit)>{{ $canSubmit ? 'Submit assignment' : 'Submission complete' }} <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button></div><p class="portal-form-error" data-student-submission-error role="alert" hidden></p></form></section>
</section>
<script>
    (() => {
        const form = document.querySelector('[data-student-submission]');
        const fileInput = form?.querySelector('[data-student-file-input]');
        const fileDrop = form?.querySelector('[data-student-file-drop]');
        const fileList = form?.querySelector('[data-student-file-list]');
        const error = form?.querySelector('[data-student-submission-error]');
        const apiToken = () => document.querySelector('meta[name="api-token"]')?.content;
        const headers = () => ({ Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', ...(apiToken() ? { Authorization: `Bearer ${apiToken()}` } : {}) });
        const formatSize = (size) => `${(size / 1024).toFixed(1)} KB`;
        const renderFiles = () => {
            if (!fileList || !fileInput) return;
            fileList.innerHTML = [...fileInput.files].map((file) => `<div><span class="portal-document-icon"><svg class="icon icon-sm"><use href="#icon-report"/></svg></span><span><strong>${file.name.replace(/[&<>\"']/g, '')}</strong><small>${formatSize(file.size)} Â· Ready</small></span></div>`).join('');
        };
        document.querySelectorAll('[data-student-add-file]').forEach((button) => button.addEventListener('click', () => fileInput?.click()));
        fileDrop?.addEventListener('click', (event) => { if (!event.target.closest('button')) fileInput?.click(); });
        fileDrop?.addEventListener('keydown', (event) => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); fileInput?.click(); } });
        fileInput?.addEventListener('change', renderFiles);
        form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!fileInput || !form.dataset.assignmentId || !form.reportValidity()) return;
            if (!form.elements.content.value.trim() && !fileInput.files.length) {
                if (error) { error.textContent = 'Add a note or at least one file before submitting.'; error.hidden = false; }
                return;
            }
            const submit = form.querySelector('[type="submit"]');
            submit.disabled = true;
            if (error) error.hidden = true;
            const payload = new FormData(form);
            try {
                const response = await fetch(`/api/v1/assignments/${form.dataset.assignmentId}/submit`, { method: 'POST', credentials: 'same-origin', headers: headers(), body: payload });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Unable to submit assignment.');
                window.location.assign(`{{ route('student.screen', ['screen' => 'homework']) }}`);
            } catch (submissionError) {
                if (error) { error.textContent = submissionError.message; error.hidden = false; }
                submit.disabled = false;
            }
        });
    })();
</script>
@break
@case('student-calendar')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Student Portal</a><i>/</i><strong>Calendar</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Academic calendar</span><h1>Calendar</h1><p>{{ $screenMeta['description'] }}</p></div></section>
    <section class="portal-detail-grid"><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">{{ $data['month'] }}</span><h2>Academic events</h2></div></div><div class="portal-event-list">@forelse ($data['events'] as $event)<div><span class="portal-event-date portal-event-date--{{ $event['tone'] }}"><strong>{{ $event['date'] }}</strong><small>{{ $event['month'] ?? now()->format('M') }}</small></span><span><strong>{{ $event['title'] }}</strong><small>{{ $event['type'] }}</small></span></div>@empty<div class="portal-empty-state"><strong>No academic events</strong><span>Published events will appear here.</span></div>@endforelse</div></article><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Plan ahead</span><h2>Holidays</h2></div></div><div class="portal-holiday-list">@forelse ($data['holidays'] ?? [] as $holiday)<div><span class="portal-stat-icon portal-stat-icon--green"><svg class="icon icon-sm"><use href="#icon-calendar"/></svg></span><span><strong>{{ $holiday['name'] }}</strong><small>{{ $holiday['date'] }}</small></span></div>@empty<div class="portal-empty-state"><strong>No holidays published</strong><span>Academic holidays will appear here.</span></div>@endforelse</div></article></section>
</section>
@break
@case('student-courses')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Student Portal</a><i>/</i><strong>Courses</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">{{ $parentData['student']['academicYear'] }} academic year</span><h1>Courses</h1><p>{{ $screenMeta['description'] }}</p></div></section>
    <section class="portal-course-grid">@forelse ($data['courses'] as $course)<article class="portal-course-card portal-course-card--{{ $course['tone'] }}"><div class="portal-course-card__art"><svg class="icon"><use href="#icon-{{ $course['tone'] === 'green' ? 'chart' : ($course['tone'] === 'blue' ? 'book' : ($course['tone'] === 'orange' ? 'calendar' : 'graduation')) }}"/></svg></div><div class="portal-course-card__body"><span class="portal-eyebrow">{{ $course['teacher'] }}</span><h2>{{ $course['name'] }}</h2><small>{{ $course['lessons'] }}</small><div class="portal-progress"><i></i></div><div><strong>{{ $course['progress'] }}% complete</strong><a class="portal-text-button" href="{{ route('student.screen', ['screen' => 'study-materials', 'course_id' => $course['id']]) }}">Continue <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></div></div></article>@empty<div class="portal-empty-state"><strong>No courses assigned</strong><span>Your published courses will appear here when your school enrolls you.</span></div>@endforelse</section>
</section>
@break
@case('student-homework')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Student Portal</a><i>/</i><strong>Homework</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Class 10 Â· This week</span><h1>Homework</h1><p>{{ $screenMeta['description'] }}</p></div></section>
    <section class="portal-tab-list" role="tablist">@foreach ($data['tabs'] as $tab)<button class="{{ $loop->first ? 'is-active' : '' }}" type="button" role="tab" data-portal-toast="{{ $tab }} homework selected">{{ $tab }} @if ($loop->first && count($data['assignments']))<b>{{ count($data['assignments']) }}</b>@endif</button>@endforeach</section>
    <section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Assignments</span><h2>My homework</h2></div><span class="portal-count-label">{{ count($data['assignments']) }} records</span></div><div class="portal-assignment-list portal-student-assignment-list">@forelse ($data['assignments'] as $assignment)<article><span class="portal-assignment-icon portal-stat-icon--{{ $assignment['tone'] }}"><svg class="icon icon-sm"><use href="#icon-book"/></svg></span><span><small>{{ $assignment['subject'] }}</small><strong>{{ $assignment['title'] }}</strong><em>{{ $assignment['due'] }}</em></span><em class="portal-status portal-status--{{ $assignment['tone'] }}">{{ $assignment['status'] }}@if($assignment['score']) Â· {{ $assignment['score'] }}@endif</em><a class="portal-row-button" href="{{ route('student.screen', ['screen' => 'assignment-submission', 'assignment_id' => $assignment['id']]) }}">View details <svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a></article>@empty<div class="portal-empty-state"><strong>No homework assigned</strong><span>Your assignments and submission status will appear here.</span></div>@endforelse</div></section>
</section>
@break
@case('student-library')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Student Portal</a><i>/</i><strong>Library</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">{{ $portal['school'] }} library</span><h1>Library</h1><p>{{ $screenMeta['description'] }}</p></div></section>
    <section class="portal-library-search"><label class="portal-search-field"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="{{ $data['search'] ?? 'Search by title, author or ISBN' }}" aria-label="Search library"></label><select class="portal-select"><option>All categories</option><option>Fiction</option><option>Science</option><option>Reference</option></select></section>
    <section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Catalogue</span><h2>Recommended books</h2></div><span class="portal-count-label">{{ count($data['books']) }} results</span></div><div class="portal-book-grid">@forelse ($data['books'] as $book)<article><span class="portal-book-art portal-stat-icon--{{ $book['tone'] }}"><svg class="icon"><use href="#icon-book"/></svg></span><span><small>{{ $book['category'] }}</small><strong>{{ $book['title'] }}</strong><em>{{ $book['author'] }}</em></span><span class="portal-status portal-status--{{ $book['tone'] }}">{{ $book['availability'] }}</span></article>@empty<div class="portal-empty-state"><strong>No library books found</strong><span>Available books will appear here when the school updates the catalogue.</span></div>@endforelse</div></section>
    <section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Your account</span><h2>Issued books</h2></div><span class="portal-count-label">{{ count($data['issued']) }} books</span></div><div class="portal-issued-list">@forelse ($data['issued'] as $book)<div><span class="portal-book-art portal-stat-icon--blue"><svg class="icon icon-sm"><use href="#icon-book"/></svg></span><span><strong>{{ $book['title'] }}</strong><small>Issued {{ $book['issued'] }} Â· Due {{ $book['due'] }}</small></span><em class="portal-status portal-status--{{ $book['status'] === 'Overdue' ? 'danger' : 'warning' }}">{{ $book['status'] }}</em></div>@empty<div class="portal-empty-state"><strong>No issued books</strong><span>Your issued books and due dates will appear here.</span></div>@endforelse</div></section>
</section>
@break
@case('student-notifications')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Student Portal</a><i>/</i><strong>Notifications</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">School updates</span><h1>Notifications</h1><p>{{ $screenMeta['description'] }}</p></div></section>
    <section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Latest updates</span><h2>Announcements</h2></div><span class="portal-count-label">{{ collect($data['notifications'])->where('unread', true)->count() }} unread</span></div><div class="portal-notification-list">@forelse ($data['notifications'] as $notification)<article class="{{ $notification['unread'] ? 'is-unread' : '' }}"><span class="portal-stat-icon portal-stat-icon--{{ $notification['tone'] }}"><svg class="icon icon-sm"><use href="#icon-{{ $notification['icon'] }}"/></svg></span><span><strong>{{ $notification['title'] }}</strong><small>{{ $notification['copy'] }}</small><em>{{ $notification['time'] }}</em></span></article>@empty<div class="portal-empty-state"><strong>No notifications</strong><span>School announcements and learning updates will appear here.</span></div>@endforelse</div></section>
</section>
@break
@case('student-online-examination')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Student Portal</a><i>/</i><strong>Online examination</strong></div>
    <section class="portal-exam-topbar"><div><span class="portal-eyebrow">Online examination</span><h1>{{ $data['exam']['name'] }}</h1><p>{{ count($data['questions']) ? 'Read all instructions before starting. Your attempt will be submitted when the timer ends.' : 'There is no active examination assigned to your account.' }}</p></div>@if (count($data['questions']))<span class="portal-exam-timer"><small>Time remaining</small><strong>{{ $data['exam']['remaining'] ?? 'â€”' }}</strong></span>@endif</section>
    <section class="portal-exam-layout"><aside class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Before you begin</span><h2>Instructions</h2></div></div><ol class="portal-instruction-list"><li>Answer all questions.</li><li>Do not refresh or close this window.</li><li>You have one attempt for this assessment.</li><li>Review your answers before submitting.</li></ol><div class="portal-exam-meta"><span><small>Questions</small><strong>{{ $data['exam']['questions'] }}</strong></span><span><small>Duration</small><strong>{{ $data['exam']['duration'] }}</strong></span><span><small>Attempts</small><strong>{{ $data['exam']['attempts'] }}</strong></span></div></aside><section class="portal-panel">@if (count($data['questions']))<div class="portal-question-progress"><span>Question 1 of {{ count($data['questions']) }}</span><i><b></b></i></div>@foreach ($data['questions'] as $question)<article class="portal-question"><span class="portal-question-number">{{ $question['number'] }}</span><div><h2>{{ $question['text'] }}</h2><div class="portal-option-grid">@foreach ($question['options'] as $option)<label><input type="radio" name="question-{{ $question['number'] }}"><span>{{ $option }}</span></label>@endforeach</div></div></article>@endforeach<div class="portal-form-actions"></div>@else<div class="portal-empty-state"><strong>No active examination</strong><span>When an online assessment is published for you, its instructions and questions will appear here.</span></div>@endif</section></section>
</section>
@break
@case('student-profile')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Student Portal</a><i>/</i><strong>Profile</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Authorized details</span><h1>Profile</h1><p>{{ $screenMeta['description'] }}</p></div></section>
    <section class="portal-profile-hero"><span class="portal-profile-hero__avatar">{{ $portal['initials'] }}</span><span><small>Student account</small><h2>{{ $portal['name'] }}</h2><p>{{ $parentData['student']['class'] }} Â· {{ $parentData['student']['school'] }}</p></span><span class="portal-identity-status"><i></i>{{ $parentData['student']['status'] }}</span></section>
    <section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Personal and academic information</span><h2>Authorized details</h2></div></div><div class="portal-info-grid">@foreach ($data['details'] as $item)<div><small>{{ $item['label'] }}</small><strong>{{ $item['value'] }}</strong></div>@endforeach</div></section><section class="portal-info-strip"><span class="portal-info-strip__icon"><svg class="icon icon-sm"><use href="#icon-check"/></svg></span><span><strong>Read-only student profile</strong><small>{{ $data['access'] }}</small></span></section>
</section>
@break
@case('student-results')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Student Portal</a><i>/</i><strong>Results</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Published academic results</span><h1>Results</h1><p>{{ $screenMeta['description'] }}</p></div></section>
    <section class="portal-stat-grid portal-stat-grid--student">@foreach ($data['summary'] as $item)<article class="portal-stat-card"><span class="portal-stat-icon portal-stat-icon--{{ $item['tone'] }}"><svg class="icon icon-sm"><use href="#icon-{{ $item['icon'] }}"/></svg></span><span><strong>{{ $item['value'] }}</strong><b>{{ $item['label'] }}</b><small>{{ $item['hint'] }}</small></span></article>@endforeach</section>
    <section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Subject performance</span><h2>Marks and feedback</h2></div></div><div class="portal-result-list">@forelse ($data['subjects'] as $subject)<article><span class="portal-result-subject"><strong>{{ $subject['subject'] }}</strong><small>{{ $subject['feedback'] }}</small></span><strong>{{ $subject['marks'] }}</strong><em class="portal-grade-pill portal-grade-pill--{{ $subject['tone'] }}">{{ $subject['grade'] }}</em></article>@empty<div class="portal-empty-state"><strong>No results published</strong><span>Marks, grades and teacher feedback will appear here.</span></div>@endforelse</div></section>
    @if (count($data['reports']))<section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Published documents</span><h2>Report cards</h2></div></div><div class="portal-document-grid">@foreach ($data['reports'] as $report)<article><span class="portal-document-icon"><svg class="icon icon-sm"><use href="#icon-report"/></svg></span><span><strong>{{ $report['name'] }}</strong><small>{{ $report['date'] }}</small></span><a class="portal-row-button" href="{{ $report['url'] }}" target="_blank" rel="noopener" aria-label="Open {{ $report['name'] }}"><svg class="icon icon-sm"><use href="#icon-download"/></svg></a></article>@endforeach</div></section>@endif
</section>
@break
@case('student-study-materials')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Student Portal</a><i>/</i><strong>Study materials</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Learning hub</span><h1>Study materials</h1><p>{{ $screenMeta['description'] }}</p></div><label class="portal-search-field"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search materials" aria-label="Search study materials"></label></section>
    <section class="portal-tab-list">@foreach ($data['filters'] as $filter)<button class="{{ $loop->first ? 'is-active' : '' }}" type="button" data-portal-toast="{{ $filter }} selected">{{ $filter }}</button>@endforeach</section>
    <section class="portal-material-grid">@forelse ($data['materials'] as $material)<article class="portal-material-card"><span class="portal-material-icon portal-stat-icon--{{ $material['tone'] }}"><svg class="icon"><use href="#icon-{{ $material['icon'] }}"/></svg></span><span><small>{{ $material['subject'] }} Â· {{ $material['type'] }}</small><h2>{{ $material['title'] }}</h2><em>{{ $material['meta'] }}</em></span>@if ($material['url'])<a class="portal-row-button" href="{{ $material['url'] }}" @if ($material['type'] === 'Link') target="_blank" rel="noopener noreferrer" @endif>{{ $material['type'] === 'Video' ? 'Watch' : 'Open' }} <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>@else<span class="portal-status portal-status--pending">Content unavailable</span>@endif</article>@empty<div class="portal-empty-state"><strong>No study materials</strong><span>Documents and educational videos from your enrolled courses will appear here.</span></div>@endforelse</section>
</section>
@break
@case('student-timetable')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Student Portal</a><i>/</i><strong>Timetable</strong></div>
    @php $weekStart = now()->startOfWeek(); @endphp
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">{{ $parentData['student']['class'] }} Â· Section {{ $parentData['student']['section'] }}</span><h1>Timetable</h1><p>{{ $screenMeta['description'] }}</p></div><div class="portal-view-switch"></div></section>
    <section class="portal-panel portal-schedule-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">{{ $weekStart->format('d M') }} â€“ {{ $weekStart->copy()->endOfWeek()->format('d M Y') }}</span><h2>Weekly schedule</h2></div></div><div class="portal-schedule-wrap">@if (count($data['slots']))<div class="portal-schedule-grid"><div class="portal-schedule-corner">Time</div>@foreach ($data['days'] as $day)<div class="portal-schedule-day"><strong>{{ $day }}</strong><small>{{ $weekStart->copy()->addDays($loop->index)->format('d M') }}</small></div>@endforeach @foreach ($data['slots'] as $slot)<div class="portal-schedule-time"><strong>{{ $slot['time'] }}</strong><small>Period {{ $loop->iteration }}</small></div>@foreach ($slot['lessons'] as $lesson)<div class="portal-schedule-cell {{ $lesson['is_break'] ?? false ? 'is-break' : '' }}"><strong>{{ $lesson['subject'] ?? $lesson }}</strong>@if (!empty($lesson['room']))<small>{{ $lesson['room'] }}</small>@endif</div>@endforeach @endforeach</div>@else<div class="portal-empty-state"><strong>No timetable published</strong><span>Your class schedule will appear here once the school publishes it.</span></div>@endif</div></section>
</section>
@break
@case('teacher-attendance')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Teacher Portal</a><i>/</i><strong>Attendance</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Daily attendance Â· {{ $data['date'] }}</span><h1>Attendance</h1><p>{{ $screenMeta['description'] }}</p></div><div class="portal-heading-controls"><select class="portal-select"><option>{{ $data['selectedClass'] ?: 'Select class' }}</option></select></div></section>
    <section class="portal-stat-grid portal-stat-grid--student">@foreach ($data['summary'] as $item)<article class="portal-stat-card"><span class="portal-stat-icon portal-stat-icon--{{ $item['tone'] === 'danger' ? 'orange' : $item['tone'] }}"><svg class="icon icon-sm"><use href="#icon-{{ $item['tone'] === 'green' ? 'check' : 'warning' }}"/></svg></span><span><strong>{{ $item['value'] }}</strong><b>{{ $item['label'] }}</b><small>Today</small></span></article>@endforeach</section>
    <section class="portal-panel portal-table-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">{{ $data['selectedClass'] ?: 'Class selection required' }}</span><h2>Mark attendance</h2></div><div class="portal-inline-actions"></div></div><div class="portal-table-wrap">@if (count($data['students']))<table class="portal-table"><thead><tr><th>Student</th><th>Roll no.</th><th>Status</th><th>Remarks</th><th></th></tr></thead><tbody>@foreach ($data['students'] as $student)<tr><td><strong>{{ $student['name'] }}</strong></td><td>{{ $student['roll'] }}</td><td><select class="portal-status-select portal-status-select--{{ $student['tone'] }}"><option>{{ $student['status'] }}</option><option>Present</option><option>Absent</option><option>Leave</option></select></td><td><input class="portal-table-input" type="text" placeholder="Optional note"></td><td></td></tr>@endforeach</tbody></table>@else<div class="portal-empty-state"><strong>No students available</strong><span>Select an assigned class or wait for the school roster to be available.</span></div>@endif</div></section>
</section>
@break
@case('teacher-communication')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Teacher Portal</a><i>/</i><strong>Communication</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">School-approved messaging</span><h1>Communication</h1><p>{{ $screenMeta['description'] }}</p></div></section>
    <section class="portal-detail-grid"><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Inbox</span><h2>Messages</h2></div></div><div class="portal-message-list">@forelse ($data['messages'] as $message)<div class="{{ $message['unread'] ? 'is-unread' : '' }}"><span class="portal-message-avatar">{{ collect(explode(' ', $message['from']))->map(fn ($word) => strtoupper(substr($word, 0, 1)))->take(2)->join('') }}</span><span><strong>{{ $message['from'] }}</strong><small>{{ $message['role'] }} Â· {{ $message['subject'] }}</small></span><em>{{ $message['time'] }}</em></div>@empty<div class="portal-empty-state"><strong>No messages</strong><span>School-approved conversations will appear here.</span></div>@endforelse</div></article><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">School notices</span><h2>Announcements</h2></div></div><div class="portal-notice-mini-list">@forelse ($data['notices'] as $notice)<div><span class="portal-stat-icon portal-stat-icon--{{ $notice['tone'] }}"><svg class="icon icon-sm"><use href="#icon-bell"/></svg></span><span><strong>{{ $notice['title'] }}</strong><small>{{ $notice['copy'] }}</small></span></div>@empty<div class="portal-empty-state"><strong>No notices</strong><span>School announcements will appear here.</span></div>@endforelse</div></article></section>
</section>
@break
@case('teacher-homework')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Teacher Portal</a><i>/</i><strong>Homework</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Classroom assignments</span><h1>Homework</h1><p>{{ $screenMeta['description'] }}</p></div><button class="portal-primary-button" type="button" data-teacher-open-homework-form><svg class="icon icon-sm"><use href="#icon-plus"/></svg>Create homework</button></section>
    <section class="portal-panel" id="teacher-homework-form-panel" hidden><div class="portal-panel-heading"><div><span class="portal-eyebrow">New assignment</span><h2>Create homework</h2></div><button class="portal-row-button" type="button" data-teacher-close-homework-form>Close</button></div><form class="portal-form" data-teacher-homework-form enctype="multipart/form-data"><label><span>Assigned class and subject</span><select name="context" required><option value="">Select an assigned subject</option>@foreach ($data['contexts'] ?? [] as $context)<option value="{{ $context['class_id'] }}:{{ $context['subject_id'] }}" data-academic-year="{{ $context['academic_year_id'] }}">{{ $context['class'] }} Â· {{ $context['subject'] }}</option>@endforeach</select></label><div class="portal-form-grid"><label><span>Title</span><input name="title" required maxlength="200" placeholder="Homework title"></label><label><span>Due date</span><input name="due_at" type="datetime-local" required></label></div><label><span>Instructions</span><textarea name="instructions" rows="3" maxlength="20000" placeholder="Explain what students need to submit"></textarea></label><div class="portal-form-grid"><label><span>Maximum marks</span><input name="max_marks" type="number" min="1" step="0.01"></label><label><span>Assignment type</span><select name="assignment_type"><option value="homework">Homework</option><option value="project">Project</option><option value="classwork">Classwork</option></select></label></div><label><span>Study materials</span><input name="attachments[]" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip" multiple></label><div class="portal-inline-actions"><button class="portal-outline-button" type="button" data-teacher-close-homework-form>Cancel</button><button class="portal-primary-button" type="submit">Save draft <svg class="icon icon-sm"><use href="#icon-check"/></svg></button></div></form></section>
    @php $pendingAssignments = collect($data['assignments'])->filter(fn ($assignment) => ! in_array(strtolower($assignment['status'] ?? ''), ['evaluated', 'completed'], true))->count(); @endphp
    <section class="portal-tab-list"></section>
    @php $classes = collect($data['assignments'])->pluck('class')->filter()->unique(); @endphp
    <section class="portal-panel" id="teacher-homework-review-panel" hidden><div class="portal-panel-heading"><div><span class="portal-eyebrow">Submission review</span><h2 id="teacher-homework-review-title">Assignment submissions</h2></div><button class="portal-row-button" type="button" data-teacher-close-review>Close</button></div><div class="portal-assignment-list" id="teacher-homework-submissions"></div></section>
    <section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Assignments</span><h2>Homework workflow</h2></div><select class="portal-select"><option>All classes</option>@foreach ($classes as $class)<option>{{ $class }}</option>@endforeach</select></div><div class="portal-assignment-list portal-teacher-assignment-list">@forelse ($data['assignments'] as $assignment)<article><span class="portal-assignment-icon portal-stat-icon--{{ $assignment['tone'] }}"><svg class="icon icon-sm"><use href="#icon-book"/></svg></span><span><strong>{{ $assignment['title'] }}</strong><small>{{ $assignment['class'] }} Â· Due {{ $assignment['due'] }}</small></span><strong>{{ $assignment['submitted'] }}</strong><em class="portal-status portal-status--{{ $assignment['tone'] }}">{{ $assignment['status'] }}</em>@if (strtolower($assignment['status'] ?? '') === 'draft')<button class="portal-row-button" type="button" data-teacher-publish-assignment="{{ $assignment['id'] }}">Publish</button>@endif<button class="portal-row-button" type="button" data-teacher-review-assignment="{{ $assignment['id'] }}" data-teacher-review-title="{{ $assignment['title'] }}">Review <svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></button></article>@empty<div class="portal-empty-state"><strong>No homework records</strong><span>Create an assignment to start the review workflow.</span></div>@endforelse</div></section>
</section>
<script>
    (() => {
        const panel = document.querySelector('#teacher-homework-form-panel');
        const form = document.querySelector('[data-teacher-homework-form]');
        const open = document.querySelector('[data-teacher-open-homework-form]');
        const close = document.querySelectorAll('[data-teacher-close-homework-form]');
        const reviewPanel = document.querySelector('#teacher-homework-review-panel');
        const reviewTitle = document.querySelector('#teacher-homework-review-title');
        const submissionsPanel = document.querySelector('#teacher-homework-submissions');
        const apiToken = () => document.querySelector('meta[name="api-token"]')?.content;
        const apiHeaders = (json = true) => ({
            Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            ...(json ? { 'Content-Type': 'application/json' } : {}),
            ...(apiToken() ? { Authorization: 'Bearer ' + apiToken() } : {}),
        });
        const escapeHtml = (value) => String(value ?? '').replace(/[&<>\"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '\"': '&quot;', "'": '&#039;' })[character]);
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);
        open?.addEventListener('click', () => {
            if (panel) panel.hidden = false;
            form?.querySelector('select, input')?.focus();
        });
        close.forEach((button) => button.addEventListener('click', () => { if (panel) panel.hidden = true; }));
        document.querySelectorAll('[data-teacher-close-review]').forEach((button) => button.addEventListener('click', () => {
            if (reviewPanel) reviewPanel.hidden = true;
        }));
        const renderSubmissions = (assignment) => {
            if (!submissionsPanel) return;
            const submissions = assignment.submissions || [];
            if (!submissions.length) {
                submissionsPanel.innerHTML = '<div class="portal-empty-state"><strong>No submissions yet</strong><span>Student submissions will appear here after they submit their work.</span></div>';
                return;
            }
            submissionsPanel.innerHTML = submissions.map((submission) => {
                const evaluation = submission.evaluation || {};
                const studentName = submission.student?.full_name || [submission.student?.first_name, submission.student?.last_name].filter(Boolean).join(' ') || submission.student?.name || 'Student';
                return `<article class="portal-submission-review"><span><strong>${escapeHtml(studentName)}</strong><small>${escapeHtml(submission.status || 'Submitted')} Â· Attempt ${escapeHtml(submission.attempt || 1)}</small></span><form data-teacher-evaluation="${submission.id}"><div class="portal-form-grid"><label><span>Marks</span><input name="marks" type="number" min="0" max="${escapeHtml(assignment.max_marks || '')}" step="0.01" value="${escapeHtml(evaluation.marks || '')}" required></label><label><span>Feedback</span><input name="feedback" maxlength="10000" value="${escapeHtml(evaluation.feedback || '')}"></label></div><label class="portal-checkbox"><input name="publish_feedback" type="checkbox" ${evaluation.status === 'published' ? 'checked disabled' : ''}><span>Publish feedback</span></label><button class="portal-row-button" type="submit" ${evaluation.status === 'published' ? 'disabled' : ''}>${evaluation.status === 'published' ? 'Feedback published' : 'Save evaluation'}</button></form></article>`;
            }).join('');
            submissionsPanel.querySelectorAll('[data-teacher-evaluation]').forEach((evaluationForm) => evaluationForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                const submit = evaluationForm.querySelector('[type="submit"]');
                submit.disabled = true;
                try {
                    const response = await fetch('/api/v1/submissions/' + evaluationForm.dataset.teacherEvaluation + '/evaluation', {
                        method: 'PATCH',
                        credentials: 'same-origin',
                        headers: apiHeaders(),
                        body: JSON.stringify({
                            marks: Number(evaluationForm.elements.marks.value),
                            feedback: evaluationForm.elements.feedback.value || null,
                            publish_feedback: evaluationForm.elements.publish_feedback.checked,
                        }),
                    });
                    const result = await response.json().catch(() => ({}));
                    if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Unable to save evaluation.');
                    toast('Evaluation saved.', 'success');
                    await openReview(assignment.id, assignment.title);
                } catch (error) {
                    toast(error.message, 'error');
                    submit.disabled = false;
                }
            }));
        };
        const openReview = async (assignmentId, title) => {
            if (!reviewPanel || !submissionsPanel) return;
            reviewPanel.hidden = false;
            reviewTitle.textContent = title || 'Assignment submissions';
            submissionsPanel.innerHTML = '<div class="portal-empty-state"><strong>Loading submissionsâ€¦</strong></div>';
            try {
                const response = await fetch('/api/v1/assignments/' + assignmentId, { credentials: 'same-origin', headers: apiHeaders() });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(result.message || 'Unable to load submissions.');
                renderSubmissions(result.data || {});
            } catch (error) {
                submissionsPanel.innerHTML = `<div class="portal-empty-state"><strong>${escapeHtml(error.message)}</strong></div>`;
            }
        };
        document.querySelectorAll('[data-teacher-review-assignment]').forEach((button) => button.addEventListener('click', () => openReview(button.dataset.teacherReviewAssignment, button.dataset.teacherReviewTitle)));
        document.querySelectorAll('[data-teacher-publish-assignment]').forEach((button) => button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                const response = await fetch('/api/v1/assignments/' + button.dataset.teacherPublishAssignment + '/publish', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: apiHeaders(),
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Unable to publish homework.');
                toast('Homework published and notifications queued.', 'success');
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                toast(error.message, 'error');
                button.disabled = false;
            }
        }));
        form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submit = form.querySelector('[type="submit"]');
            const context = form.elements.context.value.split(':');
            const selected = form.elements.context.selectedOptions[0];
            if (context.length !== 2 || !selected?.dataset.academicYear) {
                toast('Select an assigned class and subject.');
                return;
            }
            const payload = new FormData(form);
            payload.delete('context');
            payload.append('academic_year_id', selected.dataset.academicYear);
            payload.append('academic_class_id', context[0]);
            payload.append('subject_id', context[1]);
            submit.disabled = true;
            try {
                const response = await fetch('/api/v1/assignments', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: apiHeaders(false),
                    body: payload,
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Unable to save homework.');
                toast('Homework draft saved.', 'success');
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                toast(error.message, 'error');
                submit.disabled = false;
            }
        });
    })();
</script>
@break
@case('teacher-leave')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Teacher Portal</a><i>/</i><strong>Leave</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Employee leave</span><h1>Leave</h1><p>{{ $screenMeta['description'] }}</p></div><span class="portal-balance-chip"><strong>{{ $data['balance'] }}</strong><small>Available this year</small></span></section>
    <section class="portal-detail-grid"><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">New request</span><h2>Apply for leave</h2></div></div>@php extract(['types' => ['Personal leave', 'Medical leave', 'Annual leave']]); @endphp
<form class="portal-form" action="{{ url('/api/v1/attendance/leaves') }}" method="post" id="leave-request">
    @csrf
    @if ($role === 'parent')
        <input type="hidden" name="student_id" value="{{ $selectedStudentId }}">
    @else
        <input type="hidden" name="employee_id" value="{{ $user->getKey() }}">
    @endif
    <label>Leave type<select name="leave_type">@foreach ($types as $type)<option>{{ $type }}</option>@endforeach</select></label>
    <label>From date<input type="date" name="starts_on" required></label>
    <label>To date<input type="date" name="ends_on" required></label>
    <label>Reason<textarea name="reason" rows="3" maxlength="2000" required></textarea></label>
    <button class="portal-primary-button" @disabled($role === 'parent' && ! $selectedStudentId)>Submit request</button>
    <p role="status" aria-live="polite"></p>
</form>
<script>
    document.getElementById('leave-request').addEventListener('submit', async function (event) {
        event.preventDefault();
        const button = this.querySelector('button');
        const status = this.querySelector('[role="status"]');
        if (button.disabled) return;
        button.disabled = true;
        try {
            const headers = {Accept: 'application/json'};
            const token = document.querySelector('meta[name="api-token"]').content;
            if (token) headers.Authorization = 'Bearer ' + token;
            const response = await fetch(this.action, {method: 'POST', headers, body: new FormData(this)});
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Request failed.');
            this.reset();
            window.location.reload();
        } catch (error) {
            status.textContent = error.message;
            button.disabled = false;
        }
    });
</script>
</article><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Request history</span><h2>My applications</h2></div></div><div class="portal-request-list">@forelse ($data['requests'] as $request)<div><span><strong>{{ $request['type'] }}</strong><small>{{ $request['dates'] }} Â· {{ $request['reason'] }}</small></span><em class="portal-status portal-status--{{ $request['tone'] }}">{{ $request['status'] }}</em></div>@empty<div class="portal-empty-state"><strong>No leave requests</strong><span>Submitted requests and approval status will appear here.</span></div>@endforelse</div></article></section>
</section>
@break
@case('teacher-lesson-planning')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Teacher Portal</a><i>/</i><strong>Lesson planning</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Plan Â· teach Â· review</span><h1>Lesson planning</h1><p>{{ $screenMeta['description'] }}</p></div><button class="portal-primary-button" type="button" data-teacher-open-plan-form><svg class="icon icon-sm"><use href="#icon-plus"/></svg>Add lesson plan</button></section>
    <section class="portal-panel" id="teacher-plan-form-panel" hidden><div class="portal-panel-heading"><div><span class="portal-eyebrow">New plan</span><h2>Add lesson plan</h2></div><button class="portal-row-button" type="button" data-teacher-close-plan-form>Close</button></div><form class="portal-form" data-teacher-plan-form><label><span>Assigned class and subject</span><select name="context" required><option value="">Select an assigned subject</option>@foreach ($data['contexts'] ?? [] as $context)<option value="{{ $context['class_id'] }}:{{ $context['subject_id'] }}" data-academic-year="{{ $context['academic_year_id'] }}">{{ $context['class'] }} Â· {{ $context['subject'] }}</option>@endforeach</select></label><div class="portal-form-grid"><label><span>Lesson title</span><input name="title" required maxlength="200" placeholder="Lesson title"></label><label><span>Plan date</span><input name="plan_date" type="date" required value="{{ now()->toDateString() }}"></label></div><label><span>Objectives</span><textarea name="objectives" rows="2" maxlength="10000"></textarea></label><label><span>Activities and resources</span><textarea name="activities" rows="3" maxlength="10000"></textarea></label><div class="portal-inline-actions"><button class="portal-outline-button" type="button" data-teacher-close-plan-form>Cancel</button><button class="portal-primary-button" type="submit">Save draft <svg class="icon icon-sm"><use href="#icon-check"/></svg></button></div></form></section>
    <section class="portal-detail-grid"><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">This week</span><h2>Lesson calendar</h2></div></div><div class="portal-plan-list">@forelse ($data['plans'] as $plan)<div><span class="portal-event-date portal-event-date--{{ $plan['tone'] }}"><strong>{{ explode(' ', $plan['date'])[0] }}</strong><small>{{ explode(' ', $plan['date'])[1] }}</small></span><span><strong>{{ $plan['lesson'] }}</strong><small>{{ $plan['class'] }} Â· {{ $plan['progress'] }}</small></span></div>@empty<div class="portal-empty-state"><strong>No lesson plans</strong><span>Upcoming lesson plans will appear here.</span></div>@endforelse</div></article><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Syllabus</span><h2>Completion progress</h2></div></div><div class="portal-syllabus-list">@forelse ($data['syllabus'] as $unit)<div><span><strong>{{ $unit['name'] }}</strong><small>{{ $unit['completed'] }}</small></span><b>{{ $unit['progress'] }}%</b><i><em></em></i></div>@empty<div class="portal-empty-state"><strong>No syllabus progress</strong><span>Assigned curriculum progress will appear here.</span></div>@endforelse</div></article></section>
</section>
<script>
    (() => {
        const panel = document.querySelector('#teacher-plan-form-panel');
        const form = document.querySelector('[data-teacher-plan-form]');
        const open = document.querySelector('[data-teacher-open-plan-form]');
        const close = document.querySelectorAll('[data-teacher-close-plan-form]');
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);
        open?.addEventListener('click', () => { if (panel) panel.hidden = false; form?.querySelector('select, input')?.focus(); });
        close.forEach((button) => button.addEventListener('click', () => { if (panel) panel.hidden = true; }));
        form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submit = form.querySelector('[type="submit"]');
            const context = form.elements.context.value.split(':');
            const selected = form.elements.context.selectedOptions[0];
            if (context.length !== 2 || !selected?.dataset.academicYear) {
                toast('Select an assigned class and subject.');
                return;
            }
            const payload = {
                academic_year_id: Number(selected.dataset.academicYear),
                academic_class_id: Number(context[0]),
                subject_id: Number(context[1]),
                title: form.elements.title.value,
                plan_date: form.elements.plan_date.value,
                objectives: form.elements.objectives.value || null,
                activities: form.elements.activities.value || null,
                status: 'draft',
            };
            submit.disabled = true;
            try {
                const token = document.querySelector('meta[name="api-token"]')?.content;
                const response = await fetch('/api/v1/lesson-plans', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(token ? { Authorization: 'Bearer ' + token } : {}) },
                    body: JSON.stringify(payload),
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Unable to save lesson plan.');
                toast('Lesson plan saved.', 'success');
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                toast(error.message, 'error');
                submit.disabled = false;
            }
        });
    })();
</script>
@break
@case('teacher-marks-entry')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Teacher Portal</a><i>/</i><strong>Marks entry</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Assessment workflow</span><h1>Marks entry</h1><p>{{ $screenMeta['description'] }}</p></div><div class="portal-heading-controls"><select class="portal-select"><option>{{ $data['class'] ?: 'Select class' }}</option></select></div></section>
    <section class="portal-info-strip"><span class="portal-info-strip__icon"><svg class="icon icon-sm"><use href="#icon-info"/></svg></span><span><strong>{{ $data['assessment'] ?: 'No assessment selected' }}</strong><small>Enter marks out of {{ $data['max'] ?: 'â€”' }}. Values are validated before submission.</small></span><span class="portal-count-label">{{ count($data['students']) }} students</span></section>
    <section class="portal-panel portal-table-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">{{ $data['class'] ?: 'Class selection required' }}</span><h2>Marks grid</h2></div></div><div class="portal-table-wrap">@if (count($data['students']) && count($data['subjects']))<table class="portal-table portal-marks-table"><thead><tr><th>Student</th><th>Roll no.</th>@foreach ($data['subjects'] as $subject)<th>{{ $subject }} / {{ $data['max'] }}</th>@endforeach<th>Total</th></tr></thead><tbody>@foreach ($data['students'] as $student)<tr><td><strong>{{ $student['name'] }}</strong></td><td>{{ $student['roll'] }}</td>@foreach ($student['marks'] as $mark)<td><input class="portal-table-input" type="number" value="{{ $mark }}" min="0" max="{{ $data['max'] }}"></td>@endforeach<td><strong>{{ array_sum($student['marks']) }} / {{ count($student['marks']) * (int) $data['max'] }}</strong></td></tr>@endforeach</tbody></table>@else<div class="portal-empty-state"><strong>No marks entry data</strong><span>Published assessments and assigned students will appear here.</span></div>@endif</div></section>
</section>
@break
@case('teacher-my-classes')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Teacher Portal</a><i>/</i><strong>My classes</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">{{ $data['academicYear'] ?? now()->year }} academic year</span><h1>My classes</h1><p>{{ $screenMeta['description'] }}</p></div></section>
    <section class="portal-teacher-card-grid">@forelse ($data['classes'] as $class)<article class="portal-teacher-class-card portal-teacher-class-card--{{ $class['tone'] }}"><span class="portal-teacher-class-card__icon"><svg class="icon"><use href="#icon-school"/></svg></span><span><small>{{ $class['subject'] }}</small><h2>{{ $class['name'] }}</h2><p>{{ $class['students'] }} Â· {{ $class['room'] }}</p></span><div class="portal-teacher-class-card__footer"><span><small>Syllabus progress</small><strong>{{ $class['progress'] }}</strong></span></div></article>@empty<div class="portal-empty-state"><strong>No classes assigned</strong><span>Your authorized classes and subjects will appear here.</span></div>@endforelse</section>
</section>
@break
@case('teacher-payslips')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Teacher Portal</a><i>/</i><strong>Payslips</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Payroll documents</span><h1>Payslips</h1><p>{{ $screenMeta['description'] }}</p></div></section>
    <section class="portal-info-strip"><span class="portal-info-strip__icon"><svg class="icon icon-sm"><use href="#icon-check"/></svg></span><span><strong>{{ count($data['payslips']) ? 'Latest payslip available' : 'No payslips available' }}</strong><small>{{ count($data['payslips']) ? 'Your latest salary document is ready to download.' : 'Published salary documents will appear here.' }}</small></span><span class="portal-count-label">{{ count($data['payslips']) }} documents</span></section>
    @php $payslipYears = collect($data['payslips'])->map(fn ($payslip) => preg_match('/(20\d{2})/', (string) ($payslip['month'] ?? ''), $matches) ? $matches[1] : null)->filter()->unique()->values(); @endphp
    <section class="portal-panel portal-table-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Monthly documents</span><h2>Salary history</h2></div><select class="portal-select"><option>{{ now()->year }}</option>@foreach ($payslipYears as $year)@if ((string) $year !== (string) now()->year)<option>{{ $year }}</option>@endif @endforeach</select></div><div class="portal-table-wrap">@if (count($data['payslips']))<table class="portal-table"><thead><tr><th>Pay period</th><th>Gross salary</th><th>Net salary</th><th>Status</th><th></th></tr></thead><tbody>@foreach ($data['payslips'] as $payslip)<tr><td><strong>{{ $payslip['month'] }}</strong></td><td>{{ $payslip['gross'] }}</td><td><strong>{{ $payslip['net'] }}</strong></td><td><em class="portal-status portal-status--approved">{{ $payslip['status'] }}</em></td><td></td></tr>@endforeach</tbody></table>@else<div class="portal-empty-state"><strong>No payslips available</strong><span>Approved salary documents will appear here.</span></div>@endif</div></section>
</section>
@break
@case('teacher-profile')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Teacher Portal</a><i>/</i><strong>Profile</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Employee information</span><h1>Profile</h1><p>{{ $screenMeta['description'] }}</p></div></section>
    <section class="portal-profile-hero"><span class="portal-profile-hero__avatar">{{ $portal['initials'] }}</span><span><small>Employee account</small><h2>{{ $portal['name'] }}</h2><p>{{ collect($data['details'])->firstWhere('label', 'Role')['value'] ?? 'Authorized teacher account' }}</p></span><span class="portal-identity-status"><i></i>Active employee</span></section>
    <section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Authorized employee record</span><h2>Employee information</h2></div><span class="portal-verified-pill"><i></i>HR verified</span></div><div class="portal-info-grid">@foreach ($data['details'] as $item)<div><small>{{ $item['label'] }}</small><strong>{{ $item['value'] }}</strong></div>@endforeach</div></section>
    <section class="portal-detail-grid"><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Qualifications</span><h2>Education and credentials</h2></div></div><div class="portal-info-list">@forelse ($data['qualifications'] ?? [] as $qualification)<div><span class="portal-info-icon portal-stat-icon--blue"><svg class="icon icon-sm"><use href="#icon-graduation"/></svg></span><span><strong>{{ $qualification['qualification'] }}</strong><small>{{ $qualification['institution'] }} Â· {{ $qualification['completed_year'] }}@if ($qualification['specialization']) Â· {{ $qualification['specialization'] }}@endif</small></span></div>@empty<div class="portal-empty-state"><strong>No qualifications recorded</strong><span>HR has not added qualification records yet.</span></div>@endforelse</div></article><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Employment history</span><h2>Roles and service</h2></div></div><div class="portal-info-list">@forelse ($data['employment'] ?? [] as $record)<div><span class="portal-info-icon portal-stat-icon--green"><svg class="icon icon-sm"><use href="#icon-users"/></svg></span><span><strong>{{ $record['job_title'] }} Â· {{ $record['status'] }}</strong><small>{{ $record['department'] }} Â· {{ $record['started_on'] }} â€“ {{ $record['ended_on'] }}</small></span></div>@empty<div class="portal-empty-state"><strong>No employment history</strong><span>HR has not added employment records yet.</span></div>@endforelse</div></article></section>
    <section class="portal-info-strip"><span class="portal-info-strip__icon"><svg class="icon icon-sm"><use href="#icon-check"/></svg></span><span><strong>Managed by HR</strong><small>{{ $data['access'] }}</small></span></section>
</section>
@break
@case('teacher-student-list')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Teacher Portal</a><i>/</i><strong>Student list</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Authorized classroom access</span><h1>Student list</h1><p>{{ $screenMeta['description'] }}</p></div></section>
    @php $studentClasses = collect($data['students'])->pluck('class')->filter()->unique(); @endphp
    <section class="portal-filter-bar"><label class="portal-search-field"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search students" aria-label="Search students"></label><select class="portal-select"><option>All classes</option>@foreach ($studentClasses as $class)<option>{{ $class }}</option>@endforeach</select><span class="portal-count-label">{{ count($data['students']) }} students shown</span></section>
    <section class="portal-panel portal-table-panel"><div class="portal-table-wrap">@if (count($data['students']))<table class="portal-table"><thead><tr><th>Student</th><th>Class</th><th>Roll no.</th><th>Attendance</th><th>Status</th><th></th></tr></thead><tbody>@foreach ($data['students'] as $student)<tr><td><div class="portal-table-person"><span>{{ $student['initials'] }}</span><strong>{{ $student['name'] }}</strong></div></td><td>{{ $student['class'] }}</td><td>{{ $student['roll'] }}</td><td><strong>{{ $student['attendance'] }}</strong></td><td><em class="portal-status portal-status--{{ $student['tone'] }}">{{ $student['status'] }}</em></td><td></td></tr>@endforeach</tbody></table>@else<div class="portal-empty-state"><strong>No assigned students</strong><span>Students in your authorized classes will appear here.</span></div>@endif</div></section>
</section>
@break
@case('teacher-timetable')
@php $data = $screenData; @endphp
<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Teacher Portal</a><i>/</i><strong>Timetable</strong></div>
    @php $weekStart = now()->startOfWeek(); @endphp
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Teaching schedule Â· {{ $weekStart->format('d M') }} â€“ {{ $weekStart->copy()->endOfWeek()->format('d M Y') }}</span><h1>Timetable</h1><p>{{ $screenMeta['description'] }}</p></div><div class="portal-view-switch"></div></section>
    <section class="portal-panel portal-schedule-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">{{ auth()->user()?->name ?: 'Teacher workspace' }}</span><h2>Weekly teaching schedule</h2></div></div><div class="portal-schedule-wrap">@if (count($data['slots']))<div class="portal-schedule-grid"><div class="portal-schedule-corner">Time</div>@foreach ($data['days'] as $day)<div class="portal-schedule-day"><strong>{{ $day }}</strong><small>{{ $weekStart->copy()->addDays($loop->index)->format('d M') }}</small></div>@endforeach @foreach ($data['slots'] as $slot)<div class="portal-schedule-time"><strong>{{ $slot['time'] }}</strong><small>Period {{ $loop->iteration }}</small></div>@foreach ($slot['lessons'] as $lesson)<div class="portal-schedule-cell {{ $lesson['is_break'] ?? false ? 'is-break' : (($lesson['is_planning'] ?? false) ? 'is-planning' : '') }}"><strong>{{ $lesson['subject'] ?? $lesson }}</strong>@if (!empty($lesson['subject_name']))<small>{{ $lesson['subject_name'] }}</small>@endif</div>@endforeach @endforeach</div>@else<div class="portal-empty-state"><strong>No teaching timetable published</strong><span>Assigned classes will appear here once the schedule is available.</span></div>@endif</div></section>
</section>
@break
@endswitch
@else
    {{-- Hero / context header --}}
    <section class="ex-hero ex-hero--role" style="--ex-accent: {{ $roleUx['accent'] ?? $workspace['accent'] ?? '#174B80' }}; --ex-accent2: {{ $roleUx['accent2'] ?? '#0E827B' }}" aria-labelledby="ex-page-title" data-cc-widget="hero-{{ $workspaceKey }}">
        <span class="ex-hero__eyebrow">
            <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $roleUx['icon'] ?? $workspace['icon'] }}"/></svg>
            {{ $workspace['label'] }} workspace · {{ $roleUx['focusLabel'] ?? 'Today' }}
        </span>
        <h1 id="ex-page-title">{{ $greeting }}, {{ explode(' ', $user->name)[0] }}</h1>
        <p class="ex-hero__line">{{ $roleUx['heroLine'] ?: $workspace['tagline'] }}</p>
        @if (! empty($workspace['scope']))<p class="ex-hero__scope"><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-shield"/></svg>{{ $workspace['scope'] }}</p>@endif
        <div class="ex-hero__chips">
            <span class="ex-chip"><svg class="icon" aria-hidden="true"><use href="#icon-school"/></svg>{{ $workspaceKey === 'platform' && ! ($payload['scope']['scoped'] ?? false) ? 'All schools' : ($school->exists ? $school->name : 'All schools') }}</span>
            <span class="ex-chip"><svg class="icon" aria-hidden="true"><use href="#icon-branch"/></svg>{{ $branchName }}</span>
            <span class="ex-chip"><svg class="icon" aria-hidden="true"><use href="#icon-calendar"/></svg>{{ $academicYearName }}</span>
            <span class="ex-chip"><svg class="icon" aria-hidden="true"><use href="#icon-clock"/></svg>{{ now()->format('l, d M Y') }}</span>
            <span class="ex-chip"><svg class="icon" aria-hidden="true"><use href="#icon-shield"/></svg>Verified access</span>
        </div>
        <div class="ex-hero__actions">
            @if ($primaryItem)
                <a class="ex-btn-light" href="{{ $primaryItem['href'] }}">
                    <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $primaryItem['icon'] }}"/></svg>
                    Open {{ $primaryItem['label'] }}
                </a>
            @endif
            @if ($quickActions[0] ?? null)
                <a class="ex-btn-ghostlight" href="{{ $quickActions[0]['href'] }}">
                    <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $quickActions[0]['icon'] }}"/></svg>
                    {{ $quickActions[0]['label'] }}
                </a>
            @endif
            <button class="ex-btn-ghostlight" type="button" data-cc-open-palette>
                <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-search"/></svg>
                Search modules <kbd aria-hidden="true">⌘K</kbd>
            </button>
        </div>
    </section>

    @if (! empty($quickActions))
        <section class="ex-quick-actions" aria-labelledby="ex-quick-title" data-cc-widget="quick-actions-{{ $workspaceKey }}">
            <div class="ex-section__head ex-quick-actions__head">
                <div>
                    <h2 id="ex-quick-title">{{ $roleUx['createLabel'] ?? 'Quick' }} actions</h2>
                    <p>Fastest way into your most-used {{ $workspace['label'] }} tasks.</p>
                </div>
            </div>
            <div class="ex-quick-actions__grid">
                @foreach (array_slice($quickActions, 0, 4) as $action)
                    <x-edunexa.module-card
                        :icon="$action['icon'] ?? 'grid'"
                        :label="$action['label'] ?? 'Open module'"
                        :description="$workspace['label'].' quick action'"
                        :accent="$roleUx['accent'] ?? $workspace['accent'] ?? '#174B80'"
                        :primary="$loop->first"
                        :href="$action['href'] ?? '#'"
                    />
                @endforeach
            </div>
        </section>
    @endif

    @if ($workspaceKey === 'platform')
        <div class="ex-scope-banner" role="status">
            <svg class="icon" aria-hidden="true"><use href="#icon-school"/></svg>
            @if ($payload['scope']['scoped'] ?? false)
                <p><strong>School scope:</strong> headline metrics below cover <strong>{{ $payload['scope']['schoolName'] }}</strong> only. Platform queues (approvals, renewals, tickets) stay platform-wide.</p>
                <a class="ex-section__link" href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">View all schools</a>
            @else
                <p><strong>Platform scope:</strong> showing every school on EduNexa. Use the school switcher in the top bar to scope this dashboard to a single school.</p>
            @endif
        </div>
    @endif

    @if (count($attention) > 0)
        <x-ui.alert variant="warning" :title="count($attention) . ' item' . (count($attention) === 1 ? '' : 's') . ' need attention'">
            {{ $attention[0]['title'] }} — {{ $attention[0]['copy'] }}
            <a class="ex-section__link" href="{{ $attention[0]['href'] }}">Review now</a>
            @if (count($attention) > 1)
                <small>+ {{ count($attention) - 1 }} more in the bell menu</small>
            @endif
        </x-ui.alert>
    @endif

    <section class="ex-recents" data-cc-recents hidden aria-labelledby="ex-recents-title">
        <div class="ex-section__head">
            <div>
                <h2 id="ex-recents-title">Recently used</h2>
                <p>Jump back into your last modules.</p>
            </div>
        </div>
        <div class="ex-recents__list" data-cc-recents-list></div>
    </section>

    {{-- Key metrics (live, scoped data — never placeholders) --}}
    <section aria-label="Key metrics" data-cc-widget="metrics-{{ $workspaceKey }}">
        <div class="ex-section__head">
            <div>
                <h2>{{ $roleUx['focusLabel'] ?? 'Today' }}</h2>
                <p>Live numbers for your {{ $workspace['label'] }} workspace.</p>
            </div>
        </div>
        <div class="ex-kpis">
            @forelse ($metrics as $metric)
                <x-ui.kpi
                    :icon="$metric['icon'] ?? 'grid'"
                    :value="$metric['value'] ?? 'â€”'"
                    :label="$metric['label']"
                    :hint="$metric['hint'] ?? null"
                    :tone="$metric['tone'] ?? 'blue'"
                    :detail-id="$metric['detailId'] ?? null"
                    :animate="true"
                />
            @empty
                <x-ui.kpi
                    icon="grid"
                    value="â€”"
                    label="No metrics yet"
                    hint="Metrics appear as soon as records exist in this workspace."
                    tone="blue"
                />
            @endforelse
        </div>
    </section>

    {{-- Module workspace --}}
    <section class="ex-section" aria-labelledby="ex-modules-title">
        <div class="ex-section__head">
            <div>
                <h2 id="ex-modules-title">Module workspace</h2>
                <p>Every enabled module for the {{ $workspace['label'] }} role. Access is checked again on each screen.</p>
            </div>
            @if ($primaryItem)
                <a class="ex-section__link" href="{{ $primaryItem['href'] }}">Open primary module <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></a>
            @endif
        </div>
        <div class="ex-modules">
            @foreach ($moduleItems as $item)
                <x-edunexa.module-card
                    :icon="$item['icon']"
                    :label="$item['label']"
                    :description="! empty($item['primary']) ? 'Primary module for this workspace.' : 'Open in the '.$workspace['label'].' workspace.'"
                    :accent="$workspace['accent']"
                    :primary="$item['primary'] ?? false"
                    :href="$item['href']"
                />
            @endforeach
        </div>
    </section>

    {{-- All 11 workspaces --}}
    <section class="ex-section" aria-labelledby="ex-workspaces-title">
        <div class="ex-section__head">
            <div>
                <h2 id="ex-workspaces-title">All 11 EduNexa workspaces</h2>
                <p>One product, eleven permission-aware roles. Your current workspace is highlighted; others open their secure sign-in.</p>
            </div>
        </div>
        <div class="ex-workspaces">
            @foreach ($workspaces as $wsKey => $ws)
                @php $isCurrent = $wsKey === $workspaceKey; @endphp
                <x-edunexa.workspace-tile
                    :key="$wsKey"
                    :icon="$ws['icon']"
                    :label="$ws['label']"
                    :accent="$ws['accent']"
                    :is-current="$isCurrent"
                    :href="$isCurrent
                        ? route('dashboard', ['workspace' => $wsKey], false)
                        : route('login', ['module' => $wsKey], false)"
                />
            @endforeach
        </div>
    </section>

    {{-- Role work panels + activity --}}
    <section class="ex-section">
        <div class="ex-grid-2">
            <div>
                <x-ui.card>
                    <x-slot name="header">
                        <h3>{{ $primaryItem['label'] ?? 'Workspace activity' }}</h3>
                        <p>{{ $workspaceKey === 'platform' ? (($payload['scope']['scoped'] ?? false) ? 'Recently onboarded schools â€” select one to rescope this dashboard.' : 'Recently onboarded schools across the platform â€” select a school to scope the dashboard to it.') : 'Live records scoped to your role and school context.' }}</p>
                    </x-slot>
                    @if ($primaryItem)
                        <x-slot name="actions">
                            <a class="ex-section__link" href="{{ $primaryItem['href'] }}">Open module <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></a>
                        </x-slot>
                    @endif
                    <x-slot name="body">
                        @php
    $emptyState = function (string $title, string $copy, string $icon = 'info') {
        return '<div class="ex-empty"><span class="ex-empty__icon"><svg class="icon" aria-hidden="true"><use href="#icon-'.$icon.'"/></svg></span><strong>'.e($title).'</strong><span>'.e($copy).'</span></div>';
    };
@endphp

@if ($workspaceKey === 'platform')
    <div class="ex-table-wrap">
        <table class="ex-table">
            <thead><tr><th>School</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($payload['recentSchools'] ?? [] as $row)
                <tr>
                    <td>
                        @if (! empty($row['href']))
                            <a class="ex-section__link" href="{{ $row['href'] }}"><strong>{{ $row['name'] }}</strong></a>
                        @else
                            <strong>{{ $row['name'] }}</strong>
                        @endif
                    </td>
                    <td>
                        <span class="ex-status ex-status--{{ $row['tone'] ?? 'blue' }}">{{ $row['status'] }}</span>
                        @if (($payload['scope']['schoolId'] ?? null) !== null && (int) ($payload['scope']['schoolId'] ?? 0) === (int) ($row['id'] ?? 0))
                            <span class="ex-status ex-status--blue">In scope</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="2">{!! $emptyState('No schools yet', 'Schools appear here as soon as they are onboarded to the platform.', 'school') !!}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if (! ($payload['scope']['scoped'] ?? false) && ! empty($payload['planDistribution']))
        <div style="margin-top:16px">
            <p style="margin:14px 0 4px;color:var(--ui-muted);font-size:12px;font-weight:700">SUBSCRIPTIONS BY PLAN</p>
            @foreach ($payload['planDistribution'] as $planRow)
                <div style="display:grid;gap:6px;padding:8px 2px;border-bottom:1px solid var(--ui-line)">
                    <div style="display:flex;justify-content:space-between;gap:10px"><strong style="color:var(--ui-ink);font-size:13px">{{ $planRow['label'] }}</strong><span style="color:var(--ui-muted);font-size:12px">{{ number_format($planRow['count']) }} active</span></div>
                    <div class="ex-progress" role="progressbar" aria-valuenow="{{ $planRow['count'] }}" aria-valuemin="0" aria-valuemax="{{ $planRow['max'] }}" aria-label="{{ $planRow['label'] }} subscriptions"><span style="width:{{ $planRow['percent'] }}%"></span></div>
                </div>
            @endforeach
            <p style="margin:10px 0 0;color:var(--ui-muted);font-size:12px">+{{ number_format($payload['growth']['newSchools30d'] ?? 0) }} schools onboarded in the last 30 days Â· {{ number_format($payload['growth']['trials'] ?? 0) }} trials running Â· {{ number_format($payload['growth']['pastDue'] ?? 0) }} subscriptions past due. Open <a class="ex-section__link" href="{{ route('super-admin.module', ['module' => 'subscriptions']) }}">Subscriptions</a> to act.</p>
        </div>
    @endif

@elseif ($workspaceKey === 'school_owner')
    <x-ui.list :items="collect($payload['branches'] ?? [])->map(function ($branch) {
        return [
            'icon' => 'branch',
            'title' => $branch['name'],
            'description' => number_format($branch['students'] ?? 0) . ' students Â· ' . number_format($branch['applications'] ?? 0) . ' applications',
            'tone' => 'teal',
            'detailId' => $branch['detailId'] ?? null,
        ];
    })->values()->all()" emptyMessage="No campuses configured" emptyIcon="branch" />

@elseif ($workspaceKey === 'teacher')
    <x-ui.list :items="collect($payload['todayClasses'] ?? [])->map(function ($lesson) {
        return [
            'icon' => 'calendar',
            'title' => $lesson['subject'],
            'description' => $lesson['class'] . ' Â· ' . $lesson['room'],
            'meta' => $lesson['time'],
            'tone' => $lesson['tone'] ?? 'blue',
            'status' => ['label' => 'Today', 'tone' => 'blue'],
        ];
    })->values()->all()" emptyMessage="No classes today" emptyIcon="calendar" />
    @if (! empty($payload['myClasses']))
        <p style="margin:14px 0 4px;color:var(--ui-muted);font-size:12px;font-weight:700">MY CLASSES</p>
        <x-ui.list :items="collect($payload['myClasses'])->map(function ($class) {
            return [
                'icon' => 'school',
                'title' => $class['name'],
                'description' => $class['subjects'],
                'meta' => $class['students'] . ' students',
                'tone' => $class['tone'] ?? 'blue',
            ];
        })->values()->all()" />
    @endif

@elseif ($workspaceKey === 'student')
    <x-ui.list :items="collect($payload['dueHomework'] ?? [])->map(function ($task) {
        return [
            'icon' => 'book',
            'title' => $task['title'],
            'description' => ($task['subject'] ?? '') . ' Â· Due ' . ($task['due'] ?? ''),
            'tone' => 'amber',
            'status' => ['label' => 'Pending', 'tone' => 'pending'],
        ];
    })->values()->all()" emptyMessage="Nothing due right now" emptyIcon="check" />
    @if (! empty($payload['courses']))
        <p style="margin:14px 0 4px;color:var(--ui-muted);font-size:12px;font-weight:700">MY COURSES</p>
        @foreach ($payload['courses'] as $course)
            <div style="display:grid;gap:6px;padding:10px 2px;border-bottom:1px solid var(--ui-line)">
                <div style="display:flex;justify-content:space-between;gap:10px"><strong style="color:var(--ui-ink);font-size:13px">{{ $course['title'] }}</strong><span style="color:var(--ui-muted);font-size:12px">{{ $course['progress'] }}%</span></div>
                <div class="ex-progress" role="progressbar" aria-valuenow="{{ $course['progress'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $course['title'] }} progress"><span style="width:{{ $course['progress'] }}%"></span></div>
            </div>
        @endforeach
    @endif

@elseif ($workspaceKey === 'parent')
    @if (($linkedStudents ?? collect())->count() > 1)
        <nav aria-label="Select child" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px">
            @foreach ($linkedStudents as $child)
                <a class="ex-status {{ $selectedStudent && $selectedStudent->id === $child->id ? 'ex-status--blue' : '' }}" href="?student_id={{ $child->id }}">{{ $child->first_name }} {{ $child->last_name }}</a>
            @endforeach
        </nav>
    @endif
    <div class="ex-table-wrap">
        <table class="ex-table">
            <thead><tr><th>Invoice</th><th>Balance</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($payload['invoices'] ?? [] as $invoice)
                <tr><td><strong>{{ $invoice['number'] }}</strong><small>{{ $invoice['amount'] ?? '' }}</small></td><td>{{ $invoice['balance'] ?? 'â€”' }}</td><td><span class="ex-status ex-status--{{ $invoice['tone'] ?? 'warning' }}">{{ $invoice['status'] }}</span></td></tr>
            @empty
                <tr><td colspan="3">{!! $emptyState('No invoices on record', 'Fee invoices for the selected child will appear here with itemised balances.', 'calculator') !!}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

@elseif ($workspaceKey === 'accountant')
    <div class="ex-donut-row" style="margin-bottom:14px">
        <div class="ex-donut" style="--ex-pct:{{ (float) ($payload['collectionRate'] ?? 0) }}" role="img" aria-label="Collection rate {{ $payload['collectionRate'] ?? 0 }}%">
            <span class="ex-donut__hole">{{ $payload['collectionRate'] ?? 0 }}%</span>
        </div>
        <div>
            <strong style="color:var(--ui-ink);font-size:14px">Collection rate</strong>
            <p style="margin:4px 0 0;color:var(--ui-muted);font-size:12.5px;line-height:1.55">Collected fees versus billed fees for this school. Open outstanding dues to follow up balances.</p>
        </div>
    </div>
    <div class="ex-table-wrap">
        <table class="ex-table">
            <thead><tr><th>Invoice</th><th>Student</th><th>Balance</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($payload['invoices'] ?? [] as $invoice)
                <tr>
                    <td><strong>{{ $invoice['number'] }}</strong><small>{{ $invoice['total'] ?? '' }}</small></td>
                    <td>{{ $invoice['student'] }}</td>
                    <td>{{ $invoice['balance'] ?? 'â€”' }}</td>
                    <td><span class="ex-status ex-status--{{ $invoice['tone'] ?? 'warning' }}">{{ $invoice['status'] }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4">{!! $emptyState('No invoices yet', 'Raised fee invoices will appear here with balances and payment status.', 'report') !!}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

@elseif ($workspaceKey === 'hr')
    <x-ui.list :items="collect($payload['leaveQueue'] ?? [])->map(function ($leave) {
        return [
            'icon' => 'calendar',
            'title' => $leave['who'] . ' Â· ' . $leave['type'],
            'description' => $leave['dates'] . (isset($leave['reason']) ? ' Â· ' . $leave['reason'] : ''),
            'tone' => 'amber',
            'status' => ['label' => 'Pending', 'tone' => 'pending'],
        ];
    })->values()->all()" emptyMessage="Leave queue is clear" emptyIcon="check" />
    @if (! empty($payload['departments']))
        <p style="margin:14px 0 4px;color:var(--ui-muted);font-size:12px;font-weight:700">DEPARTMENTS</p>
        <x-ui.list :items="collect($payload['departments'])->map(function ($department) {
            return [
                'icon' => 'users',
                'title' => $department['name'],
                'meta' => $department['members'] . ' members',
                'tone' => 'blue',
            ];
        })->values()->all()" />
    @endif

@elseif ($workspaceKey === 'librarian')
    <x-ui.list :items="collect($payload['overdueList'] ?? [])->map(function ($row) {
        return [
            'icon' => 'warning',
            'title' => $row['title'],
            'description' => $row['copy'] ?? '',
            'tone' => 'red',
            'status' => ['label' => 'Overdue', 'tone' => 'danger'],
        ];
    })->values()->all()" emptyMessage="Nothing overdue" emptyIcon="book" />

@elseif ($workspaceKey === 'transport_manager')
    <x-ui.list :items="collect($payload['routes'] ?? [])->map(function ($row) {
        return [
            'icon' => 'branch',
            'title' => $row['title'],
            'description' => $row['copy'] ?? '',
            'meta' => $row['time'] ?? '',
            'tone' => 'teal',
        ];
    })->values()->all()" emptyMessage="No routes configured" emptyIcon="branch" />

@elseif ($workspaceKey === 'principal')
    <x-ui.list :items="collect($payload['classes'] ?? [])->map(function ($class) {
        return [
            'icon' => 'graduation',
            'title' => $class['name'],
            'description' => $class['sections'] . ' sections',
            'meta' => number_format($class['students'] ?? 0) . ' students',
            'tone' => 'green',
        ];
    })->values()->all()" emptyMessage="No classes yet" emptyIcon="graduation" />

@else
    {{-- school_admin and any future workspace: latest applications / records --}}
    <x-ui.timeline :items="collect($payload['activity'] ?? [])->map(function ($row) {
        return [
            'icon' => $row['icon'] ?? 'report',
            'title' => $row['title'],
            'description' => $row['copy'] ?? '',
            'meta' => $row['time'] ?? '',
            'tone' => $row['tone'] ?? 'blue',
            'detailId' => $row['detailId'] ?? null,
        ];
    })->values()->all()" emptyMessage="No recent records" emptyIcon="report" />
@endif
                    </x-slot>
                </x-ui.card>
            </div>

            <div>
                @if (! empty($chartData))
                    <x-ui.card class="mb-4">
                        <x-slot name="header">
                            <h3>{{ $workspaceKey === 'platform' ? 'Schools by status' : 'Attendance trend' }}</h3>
                            <p>{{ $workspaceKey === 'platform' ? (($payload['scope']['scoped'] ?? false) ? 'Selected school only.' : 'Platform-wide school lifecycle counts.') : 'Last five recorded days (present rate).' }}</p>
                        </x-slot>
                        <x-slot name="body">
                            <div class="ex-chart" role="img" aria-label="Bar chart: {{ collect($chartData)->map(fn ($p) => ($p['label'] ?? $p['status'] ?? '').': '.($p['rate'] ?? $p['count'] ?? 0))->implode(', ') }}">
                                @foreach ($chartData as $point)
                                    @php $value = (float) ($point['rate'] ?? $point['count'] ?? 0); $height = $value > 0 ? max(4, round(($value / $chartMax) * 100)) : 0; @endphp
                                    <div class="ex-chart__col">
                                        <span class="ex-chart__value">{{ rtrim(rtrim(number_format($value, 1), '0'), '.') }}{{ $workspaceKey === 'platform' ? '' : '%' }}</span>
                                        <div class="ex-chart__bar-wrap"><div class="ex-chart__bar {{ $value <= 0 ? 'is-zero' : '' }}" style="height: {{ $height }}%"></div></div>
                                        <span class="ex-chart__label">{{ $point['label'] ?? $point['status'] ?? '' }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </x-slot>
                    </x-ui.card>
                @endif

                <x-ui.card>
                    <x-slot name="header">
                        <h3>Recent activity</h3>
                        <p>Latest updates visible to your workspace.</p>
                    </x-slot>
                    <x-slot name="body">
                        <x-ui.list>
                            @forelse ($activity as $row)
                                <x-ui.list-item
                                    :icon="$row['icon'] ?? 'bell'"
                                    :title="$row['title']"
                                    :description="$row['copy'] ?? ''"
                                    :meta="$row['time'] ?? ''"
                                    :tone="$row['tone'] ?? 'blue'"
                                />
                            @empty
                                <x-ui.empty-state
                                    icon="bell"
                                    title="No recent activity"
                                    description="Activity will appear here as records are created, submitted and approved in this workspace."
                                />
                            @endforelse
                        </x-ui.list>
                    </x-slot>
                </x-ui.card>
            </div>
        </div>
    </section>
@endif
@endsection
