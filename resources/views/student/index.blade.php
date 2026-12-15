@extends('layouts.edunexa')

@section('title')
{{ $screen === 'guardians' ? 'Guardians' : 'Students' }}
@endsection
@section('module-class')
erp-2026 school-admin-portal student-module
@endsection
@section('content')
@switch($screen)
@case('create')
<div class="content school-admin-content student-content" id="main-content" tabindex="-1">
    <div class="student-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.students.index') }}">Students</a><span>/</span><strong>Add Student</strong></div>
    <section class="page-heading student-page-heading"><div><div class="eyebrow"><i></i> Student management</div><h1>Add Student</h1><p>Create a learner profile and connect the academic, guardian and account details.</p></div></section>

    @if ($errors->any())
        <div class="vendor-error-notice" role="alert">Please correct the highlighted fields and try again.</div>
    @endif

    <form class="module-card student-create-card" method="POST" action="{{ route('school-admin.students.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="student-create-heading"><div><h2>Student registration</h2><p>Required fields are marked with <strong>*</strong>. Admission numbers are assigned automatically.</p></div><span class="student-config-note"><svg class="icon icon-sm"><use href="#icon-settings"/></svg> School fields</span></div>
        <div class="student-create-grid">
            <label class="student-field"><span>First name <sup>*</sup></span><input name="first_name" type="text" value="{{ old('first_name') }}" placeholder="Enter first name" required @error('first_name') aria-invalid="true" @enderror>@error('first_name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="student-field"><span>Last name <sup>*</sup></span><input name="last_name" type="text" value="{{ old('last_name') }}" placeholder="Enter last name" required @error('last_name') aria-invalid="true" @enderror>@error('last_name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="student-field"><span>Admission number</span><input type="text" value="Assigned after registration" readonly></label>
            <label class="student-field"><span>Date of birth <sup>*</sup></span><input name="date_of_birth" type="date" value="{{ old('date_of_birth') }}" max="{{ today()->toDateString() }}" required @error('date_of_birth') aria-invalid="true" @enderror>@error('date_of_birth')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="student-field"><span>Class</span><select name="class_name"><option value="">No class yet</option>@foreach ($classOptions as $class)<option value="{{ $class }}" @selected(old('class_name') === $class)>{{ $class }}</option>@endforeach</select></label>
            <label class="student-field"><span>Section</span><select name="section"><option value="">No section</option>@foreach ($sectionOptions as $section)<option value="{{ $section }}" @selected(old('section') === $section)>{{ $section }}</option>@endforeach</select></label>
            <label class="student-field"><span>Guardian name <sup>*</sup></span><input name="guardian_name" type="text" value="{{ old('guardian_name') }}" placeholder="Enter guardian name" required @error('guardian_name') aria-invalid="true" @enderror>@error('guardian_name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="student-field"><span>Guardian phone <sup>*</sup></span><input name="guardian_phone" type="tel" value="{{ old('guardian_phone') }}" placeholder="+94 77 123 4567" required @error('guardian_phone') aria-invalid="true" @enderror>@error('guardian_phone')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="student-field"><span>Guardian email</span><input name="guardian_email" type="email" value="{{ old('guardian_email') }}" placeholder="guardian@example.com" @error('guardian_email') aria-invalid="true" @enderror>@error('guardian_email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="student-field student-field--wide"><span>Student photo</span><span class="student-upload"><input name="photo" type="file" accept="image/png,image/jpeg,image/webp"> <svg class="icon"><use href="#icon-upload"/></svg><strong>Upload photo</strong><small>JPG, PNG or WebP Â· 2 MB max</small></span>@error('photo')<small class="field-error">{{ $message }}</small>@enderror</label>
        </div>
        <div class="module-form-actions"><span>Student profile Â· All data is school-scoped</span><a class="ui-button ui-button--quiet" href="{{ route('school-admin.students.index') }}">Cancel</a><button class="ui-button ui-button--primary" type="submit">Save student</button></div>
    </form>
</div>
@break
@case('guardians')
<div class="content school-admin-content student-content figma-listing-page" id="main-content" tabindex="-1">
    <div class="student-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><strong>Guardians</strong></div>
    <section class="page-heading student-page-heading">
        <div><h1>Guardians</h1><p>Manage guardians within your authorized workspace.</p></div>
        <div class="heading-actions"><button class="btn btn-quiet" type="button" data-student-export>Export</button><button class="btn btn-primary" type="button">New record</button></div>
    </section>
    <section class="module-card student-list-card">
        <div class="student-filter-bar figma-filter-bar">
            <label class="listing-search" for="guardian-search"><span class="sr-only">Search guardians</span><input id="guardian-search" type="search" placeholder="Search guardians" data-student-search></label>
            <select class="student-filter-select" data-student-filter="status" aria-label="Filter by status"><option value="">All statuses</option><option value="active">Active</option><option value="pending">Pending</option></select>
            <select class="student-filter-select" data-student-filter="group" aria-label="Filter by period"><option value="">Current period</option></select>
            <button class="btn btn-quiet" type="button" data-student-reset>Clear filters</button><button class="btn btn-primary" type="button" data-student-apply>Apply</button>
        </div>
        <div class="student-list-meta"><strong>Guardians overview</strong><span><span data-student-visible-count>{{ count($guardians) }}</span> records shown</span></div>
        <div class="student-table-wrap">
            <table class="data-table student-table" data-student-table><thead><tr><th>Name / reference</th><th>Class / group</th><th>Updated</th><th>Status</th><th>Action</th></tr></thead><tbody>
                @foreach ($guardians as $guardian)
                    <tr data-student-row data-search="{{ strtolower($guardian['name'].' '.$guardian['reference'].' '.$guardian['students'].' '.$guardian['group']) }}" data-group="" data-status="{{ strtolower($guardian['status']) }}"><td><span class="student-row-link"><span><strong>{{ $guardian['name'] }}</strong><small>{{ $guardian['reference'] }}</small></span></span></td><td title="{{ $guardian['students'] }}">{{ $guardian['group'] }}</td><td>{{ $guardian['updated'] }}</td><td><x-ui.badge :status="$guardian['tone']">{{ $guardian['status'] }}</x-ui.badge></td><td><button class="student-view-link" type="button">View</button></td></tr>
                @endforeach
            </tbody></table>
            <div class="student-empty" data-student-empty @if(count($guardians)) hidden @endif><strong>No guardians found</strong><span>Try another status or search term.</span></div>
        </div>
        <div class="student-list-footer"><span>Showing 1&ndash;<strong data-student-footer-count>{{ count($guardians) }}</strong> of {{ count($guardians) }} records</span><span><button class="btn btn-quiet" type="button" disabled>Previous</button><button class="btn btn-quiet" type="button" disabled>Next</button></span></div>
    </section>
    <aside class="figma-scope-notice">Access is scoped to your assigned school, campus and permissions.</aside>
</div>
@break
@case('list')
<div class="content school-admin-content student-content figma-listing-page figma-desktop-screen" id="main-content" tabindex="-1">
    <div class="student-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><strong>Students</strong></div>
    @if (session('status'))<div class="vendor-success-notice" role="status">{{ session('status') }}</div>@endif
    <section class="page-heading student-page-heading">
        <div><h1>Students</h1><p>Manage students within your authorized workspace.</p></div>
        <div class="heading-actions"><button class="btn btn-quiet" type="button" data-student-export>Export</button><a class="btn btn-primary" href="{{ route('school-admin.students.create') }}">New record</a></div>
    </section>

    <section class="module-card student-list-card">
        <div class="student-filter-bar figma-filter-bar">
            <label class="listing-search" for="student-search"><span class="sr-only">Search students</span><input id="student-search" type="search" placeholder="Search students" data-student-search></label>
            <select class="student-filter-select" data-student-filter="status" aria-label="Filter by status"><option value="">All statuses</option>@foreach ($statusOptions as $status)<option value="{{ strtolower($status) }}">{{ $status }}</option>@endforeach</select>
            <select class="student-filter-select" data-student-filter="class" aria-label="Filter by class"><option value="">Current period</option>@foreach ($classOptions as $class)<option value="{{ strtolower($class) }}">{{ $class }}</option>@endforeach</select>
            <button class="btn btn-quiet" type="button" data-student-reset>Clear filters</button>
            <button class="btn btn-primary" type="button" data-student-apply>Apply</button>
        </div>
        <div class="student-list-meta"><strong>Students overview</strong><span><span data-student-visible-count>{{ count($students) }}</span> records shown</span></div>
        <div class="student-table-wrap">
            <table class="data-table student-table" data-student-table>
                <thead><tr><th>Name / reference</th><th>Class / group</th><th>Updated</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach ($students as $student)
                        <tr data-student-row data-search="{{ strtolower($student['name'].' '.$student['admission_number'].' '.$student['class']) }}" data-class="{{ strtolower($student['class_name']) }}" data-status="{{ strtolower($student['status']) }}">
                            <td><a class="student-row-link" href="{{ route('school-admin.students.show', ['admissionNumber' => $student['admission_number']]) }}"><span><strong>{{ $student['name'] }}</strong><small>{{ $student['admission_number'] }}</small></span></a></td>
                            <td>{{ $student['class'] ?: 'Current scope' }}</td>
                            <td>{{ $student['updated'] }}</td>
                            <td><x-ui.badge :status="$student['tone']">{{ $student['status'] }}</x-ui.badge></td>
                            <td><a class="student-view-link" href="{{ route('school-admin.students.show', ['admissionNumber' => $student['admission_number']]) }}">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="student-empty" data-student-empty hidden><strong>No students found</strong><span>Try another class, status or search term.</span></div>
        </div>
        <div class="student-list-footer"><span>Showing 1&ndash;<strong data-student-footer-count>{{ count($students) }}</strong> of {{ count($students) }} records</span><span><button class="btn btn-quiet" type="button" disabled>Previous</button><button class="btn btn-quiet" type="button" disabled>Next</button></span></div>
    </section>
    <aside class="figma-scope-notice">Access is scoped to your assigned school, campus and permissions.</aside>
</div>
<section class="figma-mobile-screen" aria-label="Student directory">
    <header><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">EduNexa</a><button type="button" data-mobile-menu>Menu</button></header>
    <div class="figma-mobile-content"><p class="figma-mobile-crumb">{{ $school->name ?: 'School workspace' }} / Mobile</p><h1>Student directory</h1><p class="figma-mobile-subtitle">{{ $school->name ?: 'School workspace' }}</p><label class="figma-mobile-search"><span class="sr-only">Search records</span><input type="search" placeholder="Search records" data-mobile-record-search></label><div class="figma-mobile-records">@foreach(array_slice($students, 0, 3) as $student)<article data-mobile-record data-search="{{ strtolower($student['name'].' '.$student['admission_number'].' '.$student['class']) }}"><strong>{{ $student['name'] }} Â· {{ $student['class'] }}</strong><span>View authorized details</span><a href="{{ route('school-admin.students.show', ['admissionNumber' => $student['admission_number']]) }}">View</a></article>@endforeach</div><a class="figma-mobile-primary" href="{{ count($students) ? route('school-admin.students.show', ['admissionNumber' => $students[0]['admission_number']]) : route('school-admin.students.index') }}">View student</a><a class="figma-mobile-reference" href="#main-content">Desktop reference</a></div>
    <nav><a class="is-active" href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Home</a><span>Tasks</span><span>Alerts</span><span>Profile</span></nav>
</section>
@break
@case('profile')
<div class="content school-admin-content student-content figma-desktop-screen" id="main-content" tabindex="-1">
    <div class="student-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.students.index') }}">Students</a><span>/</span><strong>{{ $student['name'] }}</strong></div>
    <section class="page-heading student-page-heading"><div><div class="eyebrow"><i></i> Student profile</div><h1>{{ $student['name'] }}</h1><p>{{ $student['admission_number'] }} Â· {{ $student['class'] }} Â· Academic year {{ $student['academic_year'] }}</p></div><div class="heading-actions"><a class="btn btn-quiet" href="{{ route('school-admin.students.index') }}">Back to students</a><button class="btn btn-primary" type="button" data-edit-student>Edit student</button></div></section>

    <section class="student-profile-hero"><div class="student-profile-identity"><div class="student-profile-photo" aria-label="Student photo"><span>{{ $student['initials'] }}</span><small>Student photo</small></div><div><div class="student-profile-name-row"><h2>{{ $student['name'] }}</h2><x-ui.badge :status="$student['tone']">{{ $student['status'] }}</x-ui.badge></div><p>{{ $student['admission_number'] }} Â· {{ $student['class'] }} Â· Section {{ $student['section'] }}</p><span class="student-profile-meta">Roll number {{ $student['roll_number'] }} Â· {{ $student['academic_year'] }}</span></div></div><div class="student-profile-actions"><button type="button" data-print-student><svg class="icon icon-sm"><use href="#icon-report"/></svg> Print profile</button><button type="button" data-student-more aria-label="More student actions">â€¢â€¢â€¢</button></div></section>

    <section class="student-profile-shell"><nav class="student-profile-nav" role="tablist" aria-label="Student profile sections">
        @foreach (['overview' => 'Overview', 'personal' => 'Personal details', 'guardian' => 'Guardian', 'attendance' => 'Attendance', 'academic' => 'Academic', 'examination' => 'Examination', 'fees' => 'Fees', 'documents' => 'Documents', 'transport' => 'Transport', 'hostel' => 'Hostel', 'library' => 'Library', 'activity' => 'Activity'] as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" class="{{ $loop->first ? 'is-active' : '' }}" data-student-tab="{{ $key }}"><span class="student-tab-icon"><svg class="icon"><use href="#icon-{{ $key === 'overview' ? 'grid' : ($key === 'personal' ? 'student' : ($key === 'guardian' ? 'users' : ($key === 'attendance' ? 'check' : ($key === 'academic' ? 'book' : ($key === 'examination' ? 'graduation' : ($key === 'fees' ? 'calculator' : ($key === 'documents' ? 'report' : ($key === 'transport' ? 'branch' : ($key === 'hostel' ? 'school' : ($key === 'library' ? 'book' : 'clock')))))))))) }}"/></svg></span><span>{{ $label }}</span></button>
        @endforeach
    </nav><div class="student-profile-panels">
        <section class="student-profile-panel is-active" data-student-panel="overview" role="tabpanel"><div class="student-panel-heading"><div><p class="eyebrow">Student information</p><h2>Overview</h2><p>A quick view of academic progress, attendance and account health.</p></div><x-ui.badge status="information">Live record</x-ui.badge></div><div class="student-summary-grid"><div><span>Attendance</span><strong>{{ $student['attendance'] }}</strong><small>From recorded attendance</small></div><div><span>Academic average</span><strong>{{ $student['average'] }}</strong><small>From academic records</small></div><div><span>Class rank</span><strong>{{ $student['rank'] }}</strong><small>Current academic year</small></div><div><span>Fee balance</span><strong>{{ $student['outstanding'] }}</strong><small>Calculated from invoices</small></div></div><div class="student-overview-grid"><article class="student-inner-card"><div class="student-inner-heading"><h3>Personal information</h3><button type="button" data-student-tab-link="personal">View details</button></div><div class="student-info-list"><div><span>Date of birth</span><strong>{{ $student['date_of_birth'] }}</strong></div><div><span>Gender</span><strong>{{ $student['gender'] }}</strong></div><div><span>Blood group</span><strong>{{ $student['blood_group'] }}</strong></div><div><span>Admission date</span><strong>{{ $student['admission_date'] }}</strong></div></div></article><article class="student-inner-card"><div class="student-inner-heading"><h3>Primary guardian</h3><button type="button" data-student-tab-link="guardian">View details</button></div>@if (filled($student['guardians']))<div class="student-guardian-summary"><span class="student-avatar student-avatar--guardian">{{ substr($student['guardians'][0]['name'], 0, 1) }}</span><div><strong>{{ $student['guardians'][0]['name'] }}</strong><span>{{ $student['guardians'][0]['relationship'] }} Â· {{ $student['guardians'][0]['phone'] }}</span><small>{{ $student['guardians'][0]['email'] }}</small></div></div>@else<span class="muted-text">No guardian record is available.</span>@endif</article></div></section>

        @php($studentNameParts = collect(explode(' ', trim($student['name'])))->filter()->values())<section class="student-profile-panel" data-student-panel="personal" role="tabpanel"><div class="student-panel-heading"><div><p class="eyebrow">Profile tab</p><h2>Personal details</h2><p>Personal and contact information recorded for this student.</p></div><button class="ui-button ui-button--outline" type="button" data-edit-student>Edit details</button></div><div class="student-detail-grid"><div class="student-detail-block"><span>First name</span><strong>{{ $studentNameParts->first() ?: 'â€”' }}</strong></div><div class="student-detail-block"><span>Last name</span><strong>{{ $studentNameParts->slice(1)->join(' ') ?: 'â€”' }}</strong></div><div class="student-detail-block"><span>Date of birth</span><strong>{{ $student['date_of_birth'] }}</strong></div><div class="student-detail-block"><span>Gender</span><strong>{{ $student['gender'] }}</strong></div><div class="student-detail-block"><span>Blood group</span><strong>{{ $student['blood_group'] }}</strong></div><div class="student-detail-block"><span>Admission date</span><strong>{{ $student['admission_date'] }}</strong></div><div class="student-detail-block student-detail-block--wide"><span>Address</span><strong>{{ $student['address'] }}</strong><small>{{ $student['phone'] }} Â· {{ $student['email'] }}</small></div></div></section>

        <section class="student-profile-panel" data-student-panel="guardian" role="tabpanel"><div class="student-panel-heading"><div><p class="eyebrow">Family connections</p><h2>Guardian details</h2><p>Parents and guardians authorised to receive updates.</p></div><button class="ui-button ui-button--primary" type="button">Add guardian</button></div><div class="guardian-card-grid">@forelse ($student['guardians'] as $guardian)<article class="guardian-card"><div class="guardian-card__top"><span class="student-avatar student-avatar--guardian">{{ $guardian['initials'] }}</span>@if ($guardian['primary'])<x-ui.badge status="approved">Primary</x-ui.badge>@endif</div><h3>{{ $guardian['name'] }}</h3><p>{{ $guardian['relationship'] }}</p><div><span>{{ $guardian['phone'] }}</span><span>{{ $guardian['email'] }}</span></div><button type="button" class="student-text-button">Edit guardian</button></article>@empty<div class="listing-empty"><strong>No guardian records</strong><span>Authorised guardians will appear here.</span></div>@endforelse</div></section>

        <section class="student-profile-panel" data-student-panel="attendance" role="tabpanel"><div class="student-panel-heading"><div><p class="eyebrow">Daily and monthly attendance</p><h2>Attendance</h2><p>Attendance performance for the current academic year.</p></div><span class="student-tab-select">{{ $student['academic_year'] }}</span></div><div class="student-attendance-summary"><div><span>Overall attendance</span><strong>{{ $student['attendance'] }}</strong><small>{{ $student['attendance_present'] }} present Â· {{ $student['attendance_absent'] }} absent Â· {{ $student['attendance_late'] }} late</small></div><div class="student-attendance-ring"><span>{{ $student['attendance'] }}<small>present</small></span></div><div><span>Days attended</span><strong>{{ $student['attendance_present'] }} / {{ $student['attendance_total'] }}</strong><small>{{ $student['attendance_absent'] }} days absent in recorded data</small></div></div><div class="student-month-grid"><div class="student-month-header"><span>Monthly attendance</span><strong>Present</strong><strong>Absent</strong></div>@forelse ($student['monthly_attendance'] as $month)<div class="student-month-row"><span>{{ $month['month'] }}</span><div class="student-month-bar"><i></i></div><strong>{{ $month['present'] }}</strong><strong>{{ $month['absent'] }}</strong></div>@empty<div class="listing-empty"><strong>No attendance records</strong><span>Attendance will appear after records are submitted.</span></div>@endforelse</div></section>

        <section class="student-profile-panel" data-student-panel="academic" role="tabpanel"><div class="student-panel-heading"><div><p class="eyebrow">Class history and subjects</p><h2>Academic</h2><p>Current placement and previous academic history.</p></div><span class="student-year-pill">{{ $student['academic_year'] }}</span></div><div class="student-inner-card student-history-card"><h3>Class history</h3><div class="student-history-table"><div><span>Academic year</span><span>Class</span><span>Status</span></div>@forelse ($student['classHistory'] as $history)<div><strong>{{ $history['year'] }}</strong><strong>{{ $history['class'] }}</strong><x-ui.badge status="{{ $history['status'] === 'Current' ? 'active' : 'information' }}">{{ $history['status'] }}</x-ui.badge></div>@empty<div class="listing-empty"><strong>No class history</strong><span>Academic placement records will appear here.</span></div>@endforelse</div></div><div class="student-inner-card student-subject-card"><div class="student-inner-heading"><h3>Current subjects</h3><button type="button" class="student-text-button">View timetable</button></div><div class="student-subject-grid">@forelse ($student['subjects'] as $subject)<div><span class="subject-grade">{{ $subject['grade'] }}</span><span><strong>{{ $subject['name'] }}</strong><small>{{ $subject['teacher'] }}</small></span><b>{{ $subject['score'] }}</b></div>@empty<div class="listing-empty"><strong>No subject allocations</strong><span>Subject mappings will appear after academic setup.</span></div>@endforelse</div></div></section>

        <section class="student-profile-panel" data-student-panel="examination" role="tabpanel"><div class="student-panel-heading"><div><p class="eyebrow">Marks, grades and report cards</p><h2>Examination</h2><p>Assessment history for the current academic year.</p></div><button class="ui-button ui-button--outline" type="button">Download report card</button></div><div class="student-exam-table"><div><span>Assessment</span><span>Date</span><span>Marks</span><span>Grade</span><span></span></div>@forelse ($student['exams'] as $exam)<div><strong>{{ $exam['name'] }}</strong><span>{{ $exam['date'] }}</span><strong>{{ $exam['marks'] }}</strong><span class="exam-grade">{{ $exam['grade'] }}</span><button type="button" class="student-text-button">View report</button></div>@empty<div class="listing-empty"><strong>No examination records</strong><span>Published results will appear here.</span></div>@endforelse</div></section>

        <section class="student-profile-panel" data-student-panel="fees" role="tabpanel"><div class="student-panel-heading"><div><p class="eyebrow">Invoices and payments</p><h2>Fees</h2><p>Tuition, transport and other account activity.</p></div><x-ui.badge status="pending">{{ $student['outstanding'] }} outstanding</x-ui.badge></div><div class="student-fee-summary"><div><span>Total billed</span><strong>{{ $student['total_billed'] }}</strong></div><div><span>Paid to date</span><strong>{{ $student['total_paid'] }}</strong></div><div><span>Outstanding</span><strong>{{ $student['outstanding'] }}</strong></div></div><div class="student-invoice-table"><div><span>Invoice</span><span>Description</span><span>Due date</span><span>Amount</span><span>Status</span></div>@forelse ($student['invoices'] as $invoice)<div><strong>{{ $invoice['number'] }}</strong><span>{{ $invoice['description'] }}</span><span>{{ $invoice['date'] }}</span><strong>{{ $invoice['amount'] }}</strong><x-ui.badge :status="$invoice['tone']">{{ $invoice['status'] }}</x-ui.badge></div>@empty<div class="listing-empty"><strong>No fee invoices</strong><span>Invoice records will appear here.</span></div>@endforelse</div></section>

        <section class="student-profile-panel" data-student-panel="documents" role="tabpanel"><div class="student-panel-heading"><div><p class="eyebrow">Uploaded documents and certificates</p><h2>Documents</h2><p>Keep the student record complete and ready for verification.</p></div><button class="ui-button ui-button--primary" type="button">Upload document</button></div><div class="student-document-list">@forelse ($student['documents'] as $document)<div><span class="student-document-icon {{ $document['tone'] }}"><svg class="icon"><use href="#icon-report"/></svg></span><span><strong>{{ $document['name'] }}</strong><small>{{ $document['type'] }} Â· Updated {{ $document['updated'] }}</small></span><x-ui.badge :status="$document['tone']">{{ $document['status'] }}</x-ui.badge><button type="button" class="student-text-button">Preview</button></div>@empty<div class="listing-empty"><strong>No documents uploaded</strong><span>Uploaded documents will appear here.</span></div>@endforelse</div></section>

        <section class="student-profile-panel" data-student-panel="transport" role="tabpanel"><div class="student-panel-heading"><div><p class="eyebrow">Route and pickup location</p><h2>Transport</h2><p>Assigned school transport details.</p></div><x-ui.badge status="information">{{ $student['transport']['status'] }}</x-ui.badge></div><div class="student-transport-card"><div class="transport-map-placeholder"><svg class="icon"><use href="#icon-branch"/></svg><span>Route map</span><small>No route data available</small></div><div class="student-transport-details"><div><span>Route</span><strong>{{ $student['transport']['route'] }}</strong></div><div><span>Vehicle and attendant</span><strong>{{ $student['transport']['vehicle'] }}</strong></div><div><span>Pickup</span><strong>{{ $student['transport']['pickup'] }}</strong></div><div><span>Drop-off</span><strong>{{ $student['transport']['dropoff'] }}</strong></div></div></div></section>

        <section class="student-profile-panel" data-student-panel="hostel" role="tabpanel"><div class="student-panel-heading"><div><p class="eyebrow">Room and bed allocation</p><h2>Hostel</h2><p>Residential allocation and boarding status.</p></div><x-ui.badge status="information">{{ $student['hostel']['status'] }}</x-ui.badge></div><div class="student-hostel-card"><span class="student-hostel-icon"><svg class="icon"><use href="#icon-school"/></svg></span><div><strong>{{ $student['hostel']['hostel'] }}</strong><span>Room {{ $student['hostel']['room'] }} Â· Bed {{ $student['hostel']['bed'] }}</span><small>Hostel allocation data is not available for this student.</small></div><button class="ui-button ui-button--outline" type="button">Manage allocation</button></div></section>

        <section class="student-profile-panel" data-student-panel="library" role="tabpanel"><div class="student-panel-heading"><div><p class="eyebrow">Issued books and fines</p><h2>Library</h2><p>Current loans and library account balance.</p></div><x-ui.badge status="pending">{{ $student['library']['fines'] }} fines</x-ui.badge></div><div class="student-library-table"><div><span>Book</span><span>Issued</span><span>Due</span><span>Status</span><span></span></div>@forelse ($student['library']['books'] as $book)<div><strong>{{ $book['title'] }}</strong><span>{{ $book['issued'] }}</span><span>{{ $book['due'] }}</span><x-ui.badge status="{{ $book['status'] === 'Overdue' ? 'pending' : 'information' }}">{{ $book['status'] }}</x-ui.badge><button type="button" class="student-text-button">View loan</button></div>@empty<div class="listing-empty"><strong>No library loans</strong><span>Issued books will appear here.</span></div>@endforelse</div></section>

        <section class="student-profile-panel" data-student-panel="activity" role="tabpanel"><div class="student-panel-heading"><div><p class="eyebrow">Authorized record history</p><h2>Activity</h2><p>Recent changes and actions on this student record.</p></div><button class="ui-button ui-button--outline" type="button">Export activity</button></div><div class="student-activity-list">@forelse ($student['activity'] as $event)<div><span class="student-activity-dot"></span><span><strong>{{ $event['title'] }}</strong><small>{{ $event['date'] }} Â· {{ $event['user'] }}</small><p>{{ $event['copy'] }}</p></span></div>@empty<div class="listing-empty"><strong>No activity recorded</strong><span>Authorised changes will appear here.</span></div>@endforelse</div></section>
    </div></section>
</div>
<section class="figma-mobile-screen" aria-label="Student profile">
    <header><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">EduNexa</a><button type="button" data-mobile-menu>Menu</button></header>
    <div class="figma-mobile-content"><p class="figma-mobile-crumb">{{ $school->name ?: 'School workspace' }} / Mobile</p><h1>Student profile</h1><p class="figma-mobile-subtitle">{{ $school->name ?: 'School workspace' }}</p><div class="figma-mobile-details"><strong>Student Â· {{ $student['admission_number'] }}</strong><strong>Class Â· {{ $student['class'] }}</strong><strong>Academic year Â· {{ $student['academic_year'] }}</strong><strong>Guardian link Â· {{ filled($student['guardians']) ? 'Verified' : 'Pending' }}</strong></div><button class="figma-mobile-primary" type="button" data-mobile-profile>View profile</button><a class="figma-mobile-reference" href="#main-content">Desktop reference</a></div>
    <nav><a class="is-active" href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Home</a><span>Tasks</span><span>Alerts</span><span>Profile</span></nav>
</section>
@break
@endswitch
<script>
    (() => {
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

        const search = document.querySelector('[data-student-search]');
        const filters = [...document.querySelectorAll('[data-student-filter]')];
        const rows = [...document.querySelectorAll('[data-student-row]')];
        const visibleCount = document.querySelector('[data-student-visible-count]');
        const footerCount = document.querySelector('[data-student-footer-count]');
        const empty = document.querySelector('[data-student-empty]');
        const applyFilters = () => {
            if (!rows.length) return;
            const query = (search?.value || '').trim().toLowerCase();
            let visible = 0;
            rows.forEach((row) => {
                const matchesSearch = !query || row.dataset.search.includes(query);
                const matchesFilters = filters.every((filter) => !filter.value || row.dataset[filter.dataset.studentFilter] === filter.value.toLowerCase());
                const show = matchesSearch && matchesFilters;
                row.hidden = !show;
                if (show) visible += 1;
            });
            if (visibleCount) visibleCount.textContent = visible;
            if (footerCount) footerCount.textContent = visible;
            if (empty) empty.hidden = visible !== 0;
        };
        search?.addEventListener('input', applyFilters);
        filters.forEach((filter) => filter.addEventListener('change', applyFilters));
        document.querySelector('[data-student-apply]')?.addEventListener('click', applyFilters);
        document.querySelector('[data-student-reset]')?.addEventListener('click', () => {
            if (search) search.value = '';
            filters.forEach((filter) => { filter.value = ''; });
            applyFilters();
        });
        document.querySelector('[data-student-export]')?.addEventListener('click', () => {
            const visibleRows = rows.filter((row) => !row.hidden);
            const isGuardianList = document.querySelector('h1')?.textContent?.trim() === 'Guardians';
            const csvRows = [[isGuardianList ? 'Guardian' : 'Student', isGuardianList ? 'Contact' : 'Admission number', 'Class', 'Status'], ...visibleRows.map((row) => {
                const cells = row.querySelectorAll('td');
                const student = cells[0]?.querySelector('strong')?.textContent?.trim() || '';
                const admissionNumber = cells[0]?.querySelector('small')?.textContent?.trim() || '';
                const className = cells[1]?.textContent?.trim() || '';
                const status = cells[3]?.textContent?.trim() || '';

                return [student, admissionNumber, className, status];
            })];
            const escapeCsv = (value) => `"${String(value).replaceAll('"', '""')}"`;
            const blob = new Blob([csvRows.map((row) => row.map(escapeCsv).join(',')).join('\n')], { type: 'text/csv;charset=utf-8' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = isGuardianList ? 'guardians.csv' : 'students.csv';
            link.click();
            URL.revokeObjectURL(link.href);
            toast(`${visibleRows.length} ${isGuardianList ? 'guardians' : 'students'} exported`, 'success');
        });

        const activateTab = (key) => {
            document.querySelectorAll('[data-student-tab]').forEach((tab) => {
                const active = tab.dataset.studentTab === key;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            document.querySelectorAll('[data-student-panel]').forEach((panel) => panel.classList.toggle('is-active', panel.dataset.studentPanel === key));
        };
        document.querySelectorAll('[data-student-tab]').forEach((tab) => tab.addEventListener('click', () => activateTab(tab.dataset.studentTab)));
        document.querySelectorAll('[data-student-tab-link]').forEach((link) => link.addEventListener('click', () => activateTab(link.dataset.studentTabLink)));
        document.querySelector('[data-print-student]')?.addEventListener('click', () => window.print());
        document.querySelector('[data-edit-student]')?.addEventListener('click', () => toast('Student editing mode enabled'));
    })();
</script>
@endsection
