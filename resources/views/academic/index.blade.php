@extends('layouts.edunexa')

@section('title')
Academics
@endsection
@section('module-class')
erp-2026 school-admin-portal academic-module
@endsection
@section('content')
@switch($screen)
@case('academic-year')
<div class="content school-admin-content academic-content" id="main-content" tabindex="-1">
    <div class="academic-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.academics.index') }}">Academics</a><span>/</span><strong>Academic year</strong></div>
    <section class="page-heading academic-page-heading"><div><div class="eyebrow"><i></i> Academic management</div><h1>Academic year</h1><p>Set the school calendar that powers terms, attendance, examinations and reports.</p></div><div class="heading-actions"><button class="btn btn-quiet" type="button" data-academic-toast="Academic year settings are managed by your school administrator">Settings</button><button class="btn btn-primary" type="button" data-open-academic-year-form><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Add academic year</button></div></section>

    <section class="academic-stat-grid" aria-label="Academic overview"><article><span class="academic-stat-icon blue"><svg class="icon"><use href="#icon-calendar"/></svg></span><strong>{{ $academicStats['currentYear'] }}</strong><small>Current academic year</small></article><article><span class="academic-stat-icon purple"><svg class="icon"><use href="#icon-clock"/></svg></span><strong>{{ $academicStats['activeTerms'] }}</strong><small>Active terms</small></article><article><span class="academic-stat-icon green"><svg class="icon"><use href="#icon-check"/></svg></span><strong>{{ $academicStats['instructionalDays'] }}</strong><small>Instructional days</small></article><article><span class="academic-stat-icon orange"><svg class="icon"><use href="#icon-report"/></svg></span><strong>{{ $academicStats['calendarEvents'] }}</strong><small>Calendar events</small></article></section>

    <section class="academic-layout academic-layout--split">
        <article class="module-card academic-list-card"><div class="module-card__heading"><div><h2>Academic years</h2><p>Manage school years and their reporting periods.</p></div><span class="academic-live"><i></i> School calendar synced</span></div><div class="academic-table-wrap"><table class="data-table academic-table"><thead><tr><th>Year name</th><th>Start date</th><th>End date</th><th>Terms</th><th>Status</th><th>Actions</th></tr></thead><tbody>@forelse ($years as $year)<tr><td><strong>{{ $year['name'] }}</strong>@if ($year['status'] === 'Current')<small class="academic-current-label">Current year</small>@endif</td><td>{{ $year['start'] }}</td><td>{{ $year['end'] }}</td><td>{{ $year['terms'] }}</td><td><x-ui.badge :status="$year['tone']">{{ $year['status'] }}</x-ui.badge></td><td>@if ($year['status'] !== 'Closed')<button class="academic-row-action" type="button" data-academic-activate="{{ $year['id'] }}" @if ($year['status'] === 'Current') disabled @endif>{{ $year['status'] === 'Current' ? 'Current' : 'Set current' }}</button><button class="academic-row-action academic-row-action--danger" type="button" data-academic-close="{{ $year['id'] }}">Close</button>@else<span>Closed</span>@endif</td></tr>@empty<tr><td colspan="6">No academic years configured.</td></tr>@endforelse</tbody></table></div></article>
        <article class="module-card academic-form-card" data-academic-year-form><div class="module-card__heading"><div><h2>Configure a year</h2><p>Create the next school year and optionally make it current.</p></div><span class="academic-form-icon"><svg class="icon"><use href="#icon-calendar"/></svg></span></div><form data-academic-year-create><div class="academic-form-grid"><label class="ui-field"><span class="ui-field__label">Year name</span><input class="ui-field__input" name="name" placeholder="e.g. 2027 / 28" type="text" maxlength="30" required></label><label class="ui-field"><span class="ui-field__label">Start date</span><input class="ui-field__input" name="starts_on" type="date" required></label><label class="ui-field"><span class="ui-field__label">End date</span><input class="ui-field__input" name="ends_on" type="date" required></label></div><label class="academic-switch"><input type="checkbox" name="is_current" value="1"><span><strong>Set as current academic year</strong><small>Students and reports will use this year by default.</small></span><i></i></label><div class="module-form-actions"><button class="ui-button ui-button--quiet" type="reset">Clear</button><button class="ui-button ui-button--primary" type="submit">Save year</button></div></form></article>
    </section>
</div>
@break
@case('allocation')
<div class="content school-admin-content academic-content" id="main-content" tabindex="-1">
    <div class="academic-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.academics.index') }}">Academics</a><span>/</span><strong>Subject allocation</strong></div>
    <section class="page-heading academic-page-heading"><div><div class="eyebrow"><i></i> Academic management</div><h1>Subject allocation</h1><p>Map classes and sections to subject teachers and weekly periods.</p></div><div class="heading-actions"><button class="btn btn-primary" type="button" data-academic-toggle="allocation-create-panel"><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Add allocation</button></div></section>
    <section class="module-card academic-form-card" id="allocation-create-panel" hidden><div class="module-card__heading"><div><h2>Allocate subject and teacher</h2><p>Assign an active school teacher to a class subject.</p></div></div><form data-academic-create="allocation"><div class="academic-form-grid"><label class="ui-field"><span class="ui-field__label">Class</span><select class="ui-field__input" name="academic_class_id" required><option value="">Select class</option>@foreach ($academicClassesForSetup as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select></label><label class="ui-field"><span class="ui-field__label">Subject</span><select class="ui-field__input" name="subject_id" required><option value="">Select subject</option>@foreach ($subjectsForSetup as $subject)<option value="{{ $subject->id }}">{{ $subject->name }} ({{ $subject->code }})</option>@endforeach</select></label><label class="ui-field"><span class="ui-field__label">Teacher</span><select class="ui-field__input" name="teacher_id"><option value="">Unassigned</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach</select></label><label class="ui-field"><span class="ui-field__label">Periods per week</span><input class="ui-field__input" name="periods_per_week" type="number" min="1" max="20" value="1" required></label></div><div class="module-form-actions"><button class="ui-button ui-button--quiet" type="button" data-academic-toggle="allocation-create-panel">Cancel</button><button class="ui-button ui-button--primary" type="submit">Save allocation</button></div></form></section>
    <section class="academic-allocation-banner"><div class="academic-form-icon"><svg class="icon"><use href="#icon-users"/></svg></div><div><strong>Subject allocation plan</strong><span>{{ $allocationSummary['complete'] }} of {{ $allocationSummary['total'] }} subject mappings are complete.</span></div><div class="academic-banner-progress"><span><i></i></span><b>{{ $allocationSummary['rate'] }}%</b></div></section>
    <section class="module-card academic-list-card"><div class="module-toolbar"><label class="listing-search" for="allocation-search"><svg class="ui-icon"><use href="#icon-search"/></svg><input id="allocation-search" type="search" placeholder="Search class, subject or teacher" data-academic-search><kbd>/</kbd></label><div class="module-toolbar__actions"><select class="module-select" data-academic-filter="class"><option value="">All classes</option><option value="10-a">10-A</option><option value="10-b">10-B</option><option value="9-a">9-A</option><option value="11-a">11-A</option></select><select class="module-select" data-academic-filter="status"><option value="">All statuses</option><option value="allocated">Allocated</option><option value="needs review">Needs review</option></select></div></div><div class="module-meta"><strong><span data-academic-visible-count>{{ count($allocations) }}</span> allocations</strong><span>Last updated today, 10:24</span></div><div class="academic-table-wrap"><table class="data-table academic-table" data-academic-table><thead><tr><th>Class</th><th>Subject</th><th>Teacher</th><th>Periods</th><th>Status</th><th>Actions</th></tr></thead><tbody>@foreach ($allocations as $allocation)<tr data-academic-row data-search="{{ strtolower($allocation['class'].' '.$allocation['subject'].' '.$allocation['teacher'].' '.$allocation['code']) }}" data-class="{{ strtolower($allocation['class']) }}" data-status="{{ strtolower($allocation['status']) }}"><td><span class="academic-class-pill">{{ $allocation['class'] }}</span></td><td><strong>{{ $allocation['subject'] }}</strong><small>{{ $allocation['code'] }}</small></td><td><div class="academic-teacher"><span class="school-avatar">{{ collect(explode(' ', $allocation['teacher']))->map(fn ($part) => substr($part, 0, 1))->take(2)->join('') }}</span>{{ $allocation['teacher'] }}</div></td><td>{{ $allocation['periods'] }}</td><td><x-ui.badge :status="$allocation['tone']">{{ $allocation['status'] }}</x-ui.badge></td><td><button class="academic-row-action" type="button" data-academic-toast="Allocation editing enabled">Edit</button></td></tr>@endforeach</tbody></table></div></section>
</div>
@break
@case('calendar')
@php($calendarStart = now()->startOfMonth())
<div class="content school-admin-content academic-content" id="main-content" tabindex="-1">
    <div class="academic-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.academics.index') }}">Academics</a><span>/</span><strong>Calendar</strong></div>
    <section class="page-heading academic-page-heading"><div><div class="eyebrow"><i></i> Academic management</div><h1>Academic calendar</h1><p>Manage holidays, terms and school events.</p></div><div class="heading-actions"><button class="btn btn-primary" type="button" data-open-holiday-form><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Add event</button></div></section>
    <section class="module-card academic-form-card" data-academic-holiday-panel hidden><div class="module-card__heading"><div><h2>Add calendar event</h2><p>Record a holiday, exam, event or working day for the selected school scope.</p></div></div><form data-academic-holiday-create><div class="academic-form-grid"><label class="ui-field"><span class="ui-field__label">Academic year</span><select class="ui-field__input" name="academic_year_id"><option value="">No year selected</option>@foreach ($academicYearsForTerms as $year)<option value="{{ $year['id'] }}" @selected($year['id'] === $currentAcademicYearId)>{{ $year['name'] }}</option>@endforeach</select></label><label class="ui-field"><span class="ui-field__label">Branch</span><select class="ui-field__input" name="branch_id"><option value="">All branches</option>@foreach ($calendarBranches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach</select></label><label class="ui-field"><span class="ui-field__label">Event name</span><input class="ui-field__input" name="name" maxlength="150" required></label><label class="ui-field"><span class="ui-field__label">Type</span><select class="ui-field__input" name="type"><option value="holiday">Holiday</option><option value="event">Event</option><option value="exam">Exam</option><option value="working_day">Working day</option></select></label><label class="ui-field"><span class="ui-field__label">Starts on</span><input class="ui-field__input" name="starts_on" type="date" required></label><label class="ui-field"><span class="ui-field__label">Ends on</span><input class="ui-field__input" name="ends_on" type="date" required></label><label class="ui-field ui-field--wide"><span class="ui-field__label">Description</span><textarea class="ui-field__input" name="description" rows="3" maxlength="5000"></textarea></label></div><div class="module-form-actions"><button class="ui-button ui-button--quiet" type="button" data-academic-close-holiday>Cancel</button><button class="ui-button ui-button--primary" type="submit">Save event</button></div></form></section>
    <section class="academic-calendar-layout"><article class="module-card academic-calendar-card"><div class="module-card__heading"><div><h2>{{ $calendarMonth['label'] }}</h2><p>{{ $calendarMonth['year'] }}</p></div><div class="academic-calendar-actions"><button type="button" data-academic-toast="Previous month">â€¹</button><button type="button" data-academic-toast="Next month">â€º</button></div></div><div class="academic-calendar-toolbar"><div><button class="is-active" type="button" data-calendar-view="month">Month</button><button type="button" data-calendar-view="week">Week</button><button type="button" data-calendar-view="day">Day</button></div><button class="academic-today-button" type="button" data-academic-toast="Calendar moved to today">Today</button></div><div class="academic-calendar-grid" data-calendar-grid><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>@for ($blank = 1; $blank < $calendarStart->dayOfWeekIso; $blank++)<span aria-hidden="true"></span>@endfor @for ($day = 1; $day <= $calendarMonth['days']; $day++)<button type="button" class="{{ $day === now()->day ? 'is-today' : '' }}"><b>{{ $day }}</b></button>@endfor</div></article><article class="module-card academic-events-card"><div class="module-card__heading"><div><h2>Upcoming events</h2><p>Important dates for your school community.</p></div><span class="academic-event-count">{{ count($calendarEvents) }} upcoming</span></div><div class="academic-event-list">@forelse ($calendarEvents as $event)<div><span class="academic-event-date {{ $event['tone'] }}"><strong>{{ $event['date'] }}</strong><small>{{ $event['month'] }}</small></span><span><strong>{{ $event['title'] }}</strong><small>{{ $event['type'] }} Â· {{ $academicYear }}</small></span><button class="academic-row-action" type="button" data-academic-toast="Event options opened">â€¢â€¢â€¢</button></div>@empty<div class="listing-empty"><strong>No upcoming events</strong><span>Configured calendar events will appear here.</span></div>@endforelse</div></article></section>
</div>
@break
@case('classes')
<div class="content school-admin-content academic-content" id="main-content" tabindex="-1">
    <div class="academic-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.academics.index') }}">Academics</a><span>/</span><strong>Classes</strong></div>
    <section class="page-heading academic-page-heading"><div><div class="eyebrow"><i></i> Academic management</div><h1>Classes</h1><p>Configure class levels, capacity and the academic owner for each year group.</p></div><div class="heading-actions"><button class="btn btn-primary" type="button" data-academic-toggle="class-create-panel"><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Add class</button></div></section>
    <section class="module-card academic-form-card" id="class-create-panel" hidden><div class="module-card__heading"><div><h2>Create class</h2><p>Add a class to an open academic year.</p></div></div><form data-academic-create="class"><div class="academic-form-grid"><label class="ui-field"><span class="ui-field__label">Academic year</span><select class="ui-field__input" name="academic_year_id"><option value="">No year selected</option>@foreach ($academicYearsForSetup as $year)<option value="{{ $year['id'] }}">{{ $year['name'] }}</option>@endforeach</select></label><label class="ui-field"><span class="ui-field__label">Class name</span><input class="ui-field__input" name="name" maxlength="80" required></label><label class="ui-field"><span class="ui-field__label">Class code</span><input class="ui-field__input" name="code" maxlength="30" required></label><label class="ui-field"><span class="ui-field__label">Capacity</span><input class="ui-field__input" name="capacity" type="number" min="0" value="0"></label></div><div class="module-form-actions"><button class="ui-button ui-button--quiet" type="button" data-academic-toggle="class-create-panel">Cancel</button><button class="ui-button ui-button--primary" type="submit">Save class</button></div></form></section>
    <section class="academic-stat-grid academic-stat-grid--compact"><article><strong>{{ $classStats['active'] }}</strong><small>Active classes</small></article><article><strong>{{ $classStats['capacity'] }}</strong><small>Total capacity</small></article><article><strong>{{ $classStats['enrolled'] }}</strong><small>Students enrolled</small></article><article><strong>{{ max($classStats['capacity'] - $classStats['enrolled'], 0) }}</strong><small>Open places</small></article></section>
    <section class="module-card academic-list-card"><div class="module-toolbar"><label class="listing-search" for="class-search"><svg class="ui-icon"><use href="#icon-search"/></svg><input id="class-search" type="search" placeholder="Search class or teacher" data-academic-search><kbd>/</kbd></label><div class="module-toolbar__actions"><select class="module-select" data-academic-filter="status"><option value="">All statuses</option><option value="active">Active</option></select><button class="ui-button ui-button--outline" type="button" data-academic-toast="Class filters opened">Advanced filters</button></div></div><div class="module-meta"><strong><span data-academic-visible-count>{{ count($classes) }}</span> classes</strong><span>{{ $academicYear }} academic year</span></div><div class="academic-table-wrap"><table class="data-table academic-table" data-academic-table><thead><tr><th>Class name</th><th>Code</th><th>Sections</th><th>Capacity</th><th>Class teacher</th><th>Status</th><th>Actions</th></tr></thead><tbody>@forelse ($classes as $class)<tr data-academic-row data-search="{{ strtolower($class['name'].' '.$class['code'].' '.$class['teacher']) }}" data-status="{{ strtolower($class['status']) }}"><td><strong>{{ $class['name'] }}</strong><small>{{ $class['enrolled'] }} students enrolled</small></td><td><span class="academic-code">{{ $class['code'] }}</span></td><td>{{ $class['sections'] }}</td><td><div class="academic-capacity"><span><i></i></span><b>{{ $class['enrolled'] }} / {{ $class['capacity'] }}</b></div></td><td>{{ $class['teacher'] }}</td><td><x-ui.badge :status="$class['tone']">{{ $class['status'] }}</x-ui.badge></td><td><div class="academic-row-actions"><button class="academic-row-action" type="button" data-academic-toast="Class editing enabled">Edit</button><button class="academic-row-action" type="button" data-academic-toast="Class details opened">View</button></div></td></tr>@empty<tr><td colspan="7">No academic classes configured.</td></tr>@endforelse</tbody></table></div><div class="academic-pagination"><span>Showing {{ count($classes) }} of {{ count($classes) }} classes</span><div><button class="ui-page-button" type="button" disabled>â€¹</button><button class="ui-page-button is-current" type="button">1</button><button class="ui-page-button" type="button" disabled>â€º</button></div></div></section>
</div>
@break
@case('curriculum')
<div class="content school-admin-content academic-content" id="main-content" tabindex="-1">
    <div class="academic-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.academics.index') }}">Academics</a><span>/</span><strong>Curriculum</strong></div>
    <section class="page-heading academic-page-heading"><div><div class="eyebrow"><i></i> Academic management</div><h1>Curriculum</h1><p>Track subject-wise syllabus coverage and keep teaching plans on schedule.</p></div><div class="heading-actions"><select class="academic-heading-select" aria-label="Select academic year">@forelse ($academicYearOptions as $year)<option>{{ $year }}</option>@empty<option>No academic year configured</option>@endforelse</select><button class="btn btn-primary" type="button" data-academic-toggle="curriculum-create-panel"><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Add syllabus unit</button></div></section>
    <section class="module-card academic-form-card" id="curriculum-create-panel" hidden><div class="module-card__heading"><div><h2>Create curriculum</h2><p>Add a curriculum and its chapters for an open academic year.</p></div></div><form data-academic-curriculum-create><div class="academic-form-grid"><label class="ui-field"><span class="ui-field__label">Academic year</span><select class="ui-field__input" name="academic_year_id" required><option value="">Select year</option>@foreach ($academicYearsForSetup as $year)<option value="{{ $year['id'] }}">{{ $year['name'] }}</option>@endforeach</select></label><label class="ui-field"><span class="ui-field__label">Class</span><select class="ui-field__input" name="academic_class_id" required><option value="">Select class</option>@foreach ($academicClassesForSetup as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select></label><label class="ui-field"><span class="ui-field__label">Subject</span><select class="ui-field__input" name="subject_id"><option value="">All subjects</option>@foreach ($subjectsForSetup as $subject)<option value="{{ $subject->id }}">{{ $subject->name }} ({{ $subject->code }})</option>@endforeach</select></label><label class="ui-field"><span class="ui-field__label">Curriculum name</span><input class="ui-field__input" name="name" maxlength="150" required placeholder="e.g. Mathematics 2026"></label></div><label class="ui-field"><span class="ui-field__label">Description</span><textarea class="ui-field__input" name="description" rows="2" maxlength="5000"></textarea></label><label class="ui-field"><span class="ui-field__label">Chapters</span><textarea class="ui-field__input" name="topics" rows="4" placeholder="One chapter per line"></textarea></label><div class="module-form-actions"><button class="ui-button ui-button--quiet" type="button" data-academic-toggle="curriculum-create-panel">Cancel</button><button class="ui-button ui-button--primary" type="submit">Save curriculum</button></div></form></section>
    <section class="academic-curriculum-summary"><div><span>Overall completion</span><strong>{{ $curriculumSummary['completion'] }}%</strong><small>Calculated from syllabus units</small></div><div class="academic-summary-bar"><span><i></i></span><small>{{ $curriculumSummary['completed'] }} of {{ $curriculumSummary['units'] }} units completed</small></div><a href="{{ route('school-admin.academics.screen', ['screen' => 'allocation']) }}">View allocations <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></section>
    <section class="academic-curriculum-grid">@forelse ($curriculum as $item)<article class="module-card curriculum-card"><div class="curriculum-card__top"><span class="curriculum-subject-icon {{ $item['tone'] }}"><svg class="icon"><use href="#icon-book"/></svg></span><x-ui.badge status="information">{{ $item['class'] }}</x-ui.badge></div><h2>{{ $item['subject'] }}</h2><p>{{ $item['teacher'] }}</p><div class="curriculum-progress-label"><span>{{ $item['completed'] }} of {{ $item['units'] }} units</span><strong>{{ $item['progress'] }}</strong></div><div class="curriculum-progress"><span class="{{ $item['tone'] }}"></span></div><div class="curriculum-card__footer"><small>Last reviewed {{ $item['review'] }}</small><button class="academic-row-action" type="button" data-academic-toast="Syllabus opened">View syllabus</button></div></article>@empty<div class="listing-empty"><strong>No curriculum units configured</strong><span>Add syllabus units to track completion.</span></div>@endforelse</section>
</div>
@break
@case('promotion')
<div class="content school-admin-content academic-content" id="main-content" tabindex="-1">
    <div class="academic-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.academics.index') }}">Academics</a><span>/</span><strong>Student promotion</strong></div>
    <section class="page-heading academic-page-heading"><div><div class="eyebrow"><i></i> Academic management</div><h1>Student promotion</h1><p>Move eligible students to their next class and prepare the new academic year.</p></div><div class="heading-actions"><button class="btn btn-quiet" type="button" data-academic-toast="Promotion report exported"><svg class="icon icon-sm"><use href="#icon-download"/></svg> Export report</button></div></section>
    <section class="academic-stepper"><div class="is-complete"><span>1</span><strong>Select source</strong><small>Choose current class</small></div><i></i><div class="is-active"><span>2</span><strong>Select students</strong><small>Review eligibility</small></div><i></i><div><span>3</span><strong>Confirm promotion</strong><small>Apply class changes</small></div></section>
    <section class="module-card academic-promotion-card"><div class="academic-promotion-controls"><label class="ui-field"><span class="ui-field__label">Source class</span><select class="ui-field__input"><option>Choose a class</option>@foreach ($classes as $class)<option>{{ $class['name'] }}</option>@endforeach</select></label><label class="ui-field"><span class="ui-field__label">Destination class</span><select class="ui-field__input"><option>Choose a destination</option>@foreach ($classes as $class)<option>{{ $class['name'] }}</option>@endforeach</select></label><div class="academic-promotion-note"><svg class="icon"><use href="#icon-check"/></svg><span><strong>Promotion workflow</strong><small>Students will retain their academic history.</small></span></div></div><div class="module-meta"><strong><span data-promotion-count>{{ $promotionEligible }}</span> of {{ $promotionTotal }} students eligible</strong><span>Unselect students who should repeat or transfer</span></div><div class="academic-table-wrap"><table class="data-table academic-table academic-promotion-table"><thead><tr><th class="academic-check-cell"><input type="checkbox" checked data-promotion-select-all aria-label="Select all students on this page"></th><th>Student</th><th>Current class</th><th>Attendance</th><th>Average</th><th>Eligibility</th></tr></thead><tbody>@foreach ($promotionStudents as $student)<tr class="{{ $student['eligible'] ? '' : 'is-disabled' }}"><td class="academic-check-cell"><input type="checkbox" {{ $student['eligible'] ? 'checked' : 'disabled' }} data-promotion-student aria-label="Select {{ $student['name'] }}"></td><td><div class="academic-student-cell"><span class="school-avatar">{{ collect(explode(' ', $student['name']))->map(fn ($part) => substr($part, 0, 1))->take(2)->join('') }}</span><span><strong>{{ $student['name'] }}</strong><small>{{ $student['admission'] }}</small></span></div></td><td><span class="academic-class-pill">{{ $student['class'] }}</span></td><td>{{ $student['attendance'] }}</td><td><strong>{{ $student['average'] }}</strong></td><td>@if ($student['eligible'])<x-ui.badge status="approved">Eligible</x-ui.badge>@else<x-ui.badge status="warning">Needs review</x-ui.badge>@endif</td></tr>@endforeach</tbody></table></div><div class="academic-promotion-pagination">{{ $promotionStudents->links() }}</div><div class="academic-promotion-footer"><span><svg class="icon icon-sm"><use href="#icon-check"/></svg> Promotion is reversible until the new year is published.</span><div><button class="ui-button ui-button--quiet" type="button" data-academic-toast="Promotion saved as draft">Save draft</button><button class="ui-button ui-button--primary" type="button" data-academic-toast="Promotion review opened">Review promotion <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button></div></div></section>
</div>
@break
@case('sections')
<div class="content school-admin-content academic-content" id="main-content" tabindex="-1">
    <div class="academic-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.academics.index') }}">Academics</a><span>/</span><strong>Sections</strong></div>
    <section class="page-heading academic-page-heading"><div><div class="eyebrow"><i></i> Academic management</div><h1>Sections</h1><p>Organise students into sections and assign a class teacher and room.</p></div><div class="heading-actions"><button class="btn btn-primary" type="button" data-academic-toggle="section-create-panel"><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Add section</button></div></section>
    <section class="module-card academic-form-card" id="section-create-panel" hidden><div class="module-card__heading"><div><h2>Create section</h2><p>Choose a class and assign an active teacher.</p></div></div><form data-academic-create="section"><div class="academic-form-grid"><label class="ui-field"><span class="ui-field__label">Class</span><select class="ui-field__input" name="academic_class_id" required><option value="">Select class</option>@foreach ($academicClassesForSetup as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select></label><label class="ui-field"><span class="ui-field__label">Section name</span><input class="ui-field__input" name="name" maxlength="30" required></label><label class="ui-field"><span class="ui-field__label">Class teacher</span><select class="ui-field__input" name="class_teacher_id"><option value="">Unassigned</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach</select></label><label class="ui-field"><span class="ui-field__label">Room</span><input class="ui-field__input" name="room" maxlength="50"></label><label class="ui-field"><span class="ui-field__label">Capacity</span><input class="ui-field__input" name="capacity" type="number" min="0" value="0"></label></div><div class="module-form-actions"><button class="ui-button ui-button--quiet" type="button" data-academic-toggle="section-create-panel">Cancel</button><button class="ui-button ui-button--primary" type="submit">Save section</button></div></form></section>
    <section class="module-card academic-list-card"><div class="module-toolbar"><label class="listing-search" for="section-search"><svg class="ui-icon"><use href="#icon-search"/></svg><input id="section-search" type="search" placeholder="Search section, class or teacher" data-academic-search><kbd>/</kbd></label><div class="module-toolbar__actions"><select class="module-select" data-academic-filter="class"><option value="">All classes</option><option value="grade 10">Grade 10</option><option value="grade 9">Grade 9</option><option value="grade 8">Grade 8</option></select><button class="ui-button ui-button--outline" type="button" data-academic-toast="Section filters opened">Filters</button></div></div><div class="module-meta"><strong><span data-academic-visible-count>{{ count($sections) }}</span> sections</strong><span>Capacity shown as students / seats</span></div><div class="academic-table-wrap"><table class="data-table academic-table" data-academic-table><thead><tr><th>Section name</th><th>Class</th><th>Students</th><th>Class teacher</th><th>Room</th><th>Availability</th><th></th></tr></thead><tbody>@foreach ($sections as $section)<tr data-academic-row data-search="{{ strtolower($section['name'].' '.$section['class'].' '.$section['teacher']) }}" data-class="{{ strtolower($section['class']) }}"><td><strong>{{ $section['name'] }}</strong></td><td>{{ $section['class'] }}</td><td><span class="academic-student-count">{{ $section['students'] }}</span></td><td>{{ $section['teacher'] }}</td><td><span class="academic-room">{{ $section['room'] }}</span></td><td><x-ui.badge :status="$section['tone']">{{ $section['status'] }}</x-ui.badge></td><td><button class="academic-row-action" type="button" data-academic-toast="Section options opened">â€¢â€¢â€¢</button></td></tr>@endforeach</tbody></table></div></section>
</div>
@break
@case('subjects')
<div class="content school-admin-content academic-content" id="main-content" tabindex="-1">
    <div class="academic-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.academics.index') }}">Academics</a><span>/</span><strong>Subjects</strong></div>
    <section class="page-heading academic-page-heading"><div><div class="eyebrow"><i></i> Academic management</div><h1>Subjects</h1><p>Maintain the school subject catalogue, assessment marks and subject types.</p></div><div class="heading-actions"><button class="btn btn-primary" type="button" data-academic-toggle="subject-create-panel"><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Add subject</button></div></section>
    <section class="module-card academic-form-card" id="subject-create-panel" hidden><div class="module-card__heading"><div><h2>Create subject</h2><p>Add a subject to this schoolâ€™s catalogue.</p></div></div><form data-academic-create="subject"><div class="academic-form-grid"><label class="ui-field"><span class="ui-field__label">Subject name</span><input class="ui-field__input" name="name" maxlength="100" required></label><label class="ui-field"><span class="ui-field__label">Subject code</span><input class="ui-field__input" name="code" maxlength="30" required></label><label class="ui-field"><span class="ui-field__label">Type</span><select class="ui-field__input" name="type"><option value="core">Core</option><option value="elective">Elective</option><option value="optional">Optional</option></select></label><label class="ui-field"><span class="ui-field__label">Maximum marks</span><input class="ui-field__input" name="maximum_marks" type="number" min="1" value="100" required></label></div><div class="module-form-actions"><button class="ui-button ui-button--quiet" type="button" data-academic-toggle="subject-create-panel">Cancel</button><button class="ui-button ui-button--primary" type="submit">Save subject</button></div></form></section>
    <section class="module-card academic-list-card"><div class="module-toolbar"><label class="listing-search" for="subject-search"><svg class="ui-icon"><use href="#icon-search"/></svg><input id="subject-search" type="search" placeholder="Search subject name or code" data-academic-search><kbd>/</kbd></label><div class="module-toolbar__actions"><select class="module-select" data-academic-filter="type"><option value="">All subject types</option><option value="core">Core</option><option value="elective">Elective</option></select><select class="module-select" data-academic-filter="status"><option value="">All statuses</option><option value="active">Active</option><option value="draft">Draft</option></select></div></div><div class="module-meta"><strong><span data-academic-visible-count>{{ count($subjects) }}</span> subjects</strong><button class="listing-reset" type="button" data-academic-reset>Reset filters</button></div><div class="academic-table-wrap"><table class="data-table academic-table" data-academic-table><thead><tr><th>Subject</th><th>Subject code</th><th>Type</th><th>Marks</th><th>Classes</th><th>Status</th><th>Actions</th></tr></thead><tbody>@foreach ($subjects as $subject)<tr data-academic-row data-search="{{ strtolower($subject['name'].' '.$subject['code'].' '.$subject['classes']) }}" data-type="{{ strtolower($subject['type']) }}" data-status="{{ strtolower($subject['status']) }}"><td><strong>{{ $subject['name'] }}</strong></td><td><span class="academic-code">{{ $subject['code'] }}</span></td><td><span class="academic-type academic-type--{{ strtolower($subject['type']) }}">{{ $subject['type'] }}</span></td><td>{{ $subject['marks'] }}</td><td>{{ $subject['classes'] }}</td><td><x-ui.badge :status="$subject['tone']">{{ $subject['status'] }}</x-ui.badge></td><td><div class="academic-row-actions"><button class="academic-row-action" type="button" data-academic-toast="Subject editing enabled">Edit</button><button class="academic-row-action" type="button" data-academic-toast="Subject allocation opened">Allocate</button></div></td></tr>@endforeach</tbody></table></div></section>
</div>
@break
@case('terms')
<div class="content school-admin-content academic-content" id="main-content" tabindex="-1">
    <div class="academic-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.academics.index') }}">Academics</a><span>/</span><strong>Terms</strong></div>
    <section class="page-heading academic-page-heading"><div><div class="eyebrow"><i></i> Academic management</div><h1>Terms</h1><p>Define term dates and keep the teaching calendar aligned across every branch.</p></div><div class="heading-actions"><a class="btn btn-quiet" href="{{ route('school-admin.academics.screen', ['screen' => 'academic-year']) }}">Academic year</a><button class="btn btn-primary" type="button" data-open-academic-term-form><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Add term</button></div></section>
    <section class="module-card academic-list-card"><div class="module-toolbar"><label class="listing-search" for="term-search"><svg class="ui-icon"><use href="#icon-search"/></svg><input id="term-search" type="search" placeholder="Search terms or academic years" data-academic-search><kbd>/</kbd></label><div class="module-toolbar__actions"><select class="module-select" data-academic-filter="year"><option value="">All academic years</option>@foreach ($academicYearOptions as $year)<option>{{ $year }}</option>@endforeach</select><select class="module-select" data-academic-filter="status"><option value="">All statuses</option><option value="active">Active</option><option value="completed">Completed</option><option value="closed">Closed</option></select></div></div><div class="module-meta"><strong><span data-academic-visible-count>{{ count($terms) }}</span> terms</strong><button class="listing-reset" type="button" data-academic-reset>Reset filters</button></div><div class="academic-table-wrap"><table class="data-table academic-table" data-academic-table><thead><tr><th>Term name</th><th>Academic year</th><th>Start date</th><th>End date</th><th>Status</th></tr></thead><tbody>@forelse ($terms as $term)<tr data-academic-row data-search="{{ strtolower($term['name'].' '.$term['year'].' '.$term['status']) }}" data-year="{{ strtolower($term['year']) }}" data-status="{{ strtolower($term['status']) }}"><td><strong>{{ $term['name'] }}</strong></td><td>{{ $term['year'] }}</td><td>{{ $term['start'] }}</td><td>{{ $term['end'] }}</td><td><x-ui.badge :status="$term['tone']">{{ $term['status'] }}</x-ui.badge></td></tr>@empty<tr><td colspan="5">No academic terms configured.</td></tr>@endforelse</tbody></table><div class="listing-empty" data-academic-empty hidden><strong>No terms found</strong><span>Try another search or filter.</span></div></div><div class="academic-pagination"><span>Showing <b data-academic-footer-count>{{ count($terms) }}</b> of {{ count($terms) }} terms</span></div></section>
    <section class="module-card academic-form-card" data-academic-term-panel hidden><div class="module-card__heading"><div><h2>Create an academic term</h2><p>The term dates must fall inside its academic year.</p></div></div><form data-academic-term-create><div class="academic-form-grid"><label class="ui-field"><span class="ui-field__label">Academic year</span><select class="ui-field__input" name="academic_year_id" required><option value="">Select year</option>@foreach ($academicYearsForTerms as $year)<option value="{{ $year['id'] }}">{{ $year['name'] }}</option>@endforeach</select></label><label class="ui-field"><span class="ui-field__label">Term name</span><input class="ui-field__input" name="name" maxlength="50" required></label><label class="ui-field"><span class="ui-field__label">Start date</span><input class="ui-field__input" name="starts_on" type="date" required></label><label class="ui-field"><span class="ui-field__label">End date</span><input class="ui-field__input" name="ends_on" type="date" required></label></div><div class="module-form-actions"><button class="ui-button ui-button--quiet" type="reset">Clear</button><button class="ui-button ui-button--primary" type="submit">Save term</button></div></form></section>
</div>
@break
@endswitch
<script>
    (() => {
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

        const request = async (path, method = 'GET', payload = null) => {
            const apiToken = document.querySelector('meta[name="api-token"]')?.content;
            const response = await fetch(path, {
                method,
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    ...(apiToken ? { 'Authorization': `Bearer ${apiToken}` } : {}),
                },
                body: payload ? JSON.stringify(payload) : undefined,
            });
            const result = await window.EdunexaUI.readApiResponse(response, 'The academic request failed.');
            return result.data;
        };

        document.querySelectorAll('[data-academic-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.academicToast)));
        document.querySelectorAll('[data-academic-toast*="filters opened"]').forEach((button) => button.addEventListener('click', () => {
            button.closest('.module-toolbar')?.querySelector('[data-academic-filter]')?.focus();
        }));

        const academicData = window.schoolAdminAcademicData || {};
        const rowIndex = (button) => {
            const row = button.closest('tr[data-academic-row]');
            if (!row) return -1;
            return [...row.parentElement.querySelectorAll('tr[data-academic-row]')].indexOf(row);
        };
        const eventIndex = (button) => {
            const item = button.closest('.academic-event-list > div');
            if (!item) return -1;
            return [...item.parentElement.querySelectorAll(':scope > div')].indexOf(item);
        };
        const editAcademicRecord = async (button, path, payload, message) => {
            button.disabled = true;
            try {
                await request(path, 'PATCH', payload);
                toast(message);
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                toast(error.message, 'error');
                button.disabled = false;
            }
        };
        const addAcademicDelete = (selector, records, path, label) => {
            document.querySelectorAll(selector).forEach((row, index) => {
                const record = records?.[index];
                if (!record?.id || row.querySelector('[data-academic-delete]')) return;
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'academic-row-action academic-row-action--danger';
                button.dataset.academicDelete = 'true';
                button.textContent = 'Delete';
                button.addEventListener('click', async () => {
                    const confirmed = await window.EdunexaUI.confirm({ heading: `Delete this ${label}?`, message: 'This action cannot be undone.', action: 'Delete', danger: true });
                    if (!confirmed) return;
                    try {
                        await request(`${path}/${record.id}`, 'DELETE');
                        window.location.reload();
                    } catch (error) {
                        toast(error.message, 'error');
                    }
                });
                const actions = row.querySelector('.academic-row-actions');
                if (actions) actions.append(button);
                else row.querySelector('td:last-child')?.append(button);
            });
        };

        document.querySelectorAll('[data-academic-toast="Class editing enabled"]').forEach((button) => button.addEventListener('click', async () => {
            const record = academicData.classes?.[rowIndex(button)];
            if (!record) return;
            const values = await window.EdunexaUI.form({ heading: 'Edit class', fields: [{ name: 'name', label: 'Class name', value: record.name }, { name: 'code', label: 'Class code', value: record.code }, { name: 'capacity', label: 'Student capacity', value: record.capacity, type: 'number', min: 1 }] });
            if (!values) return;
            editAcademicRecord(button, `/api/v1/classes/${record.id}`, { ...values, capacity: Number(values.capacity) }, 'Class updated.');
        }));
        document.querySelectorAll('[data-academic-toast="Subject editing enabled"]').forEach((button) => button.addEventListener('click', async () => {
            const record = academicData.subjects?.[rowIndex(button)];
            if (!record) return;
            const values = await window.EdunexaUI.form({ heading: 'Edit subject', fields: [{ name: 'name', label: 'Subject name', value: record.name }, { name: 'code', label: 'Subject code', value: record.code }, { name: 'maximum_marks', label: 'Maximum marks', value: record.marks, type: 'number', min: 1 }] });
            if (!values) return;
            editAcademicRecord(button, `/api/v1/subjects/${record.id}`, { ...values, maximum_marks: Number(values.maximum_marks) }, 'Subject updated.');
        }));
        document.querySelectorAll('[data-academic-toast="Section options opened"]').forEach((button) => button.addEventListener('click', async () => {
            const record = academicData.sections?.[rowIndex(button)];
            if (!record) return;
            const values = await window.EdunexaUI.form({ heading: 'Edit section', fields: [{ name: 'name', label: 'Section name', value: record.name }, { name: 'room', label: 'Room', value: record.room === 'Not assigned' ? '' : record.room, required: false }, { name: 'capacity', label: 'Section capacity', value: record.capacity, type: 'number', min: 1 }] });
            if (!values) return;
            editAcademicRecord(button, `/api/v1/sections/${record.id}`, { ...values, capacity: Number(values.capacity) }, 'Section updated.');
        }));
        document.querySelectorAll('[data-academic-toast="Allocation editing enabled"]').forEach((button) => button.addEventListener('click', async () => {
            const record = academicData.allocations?.[rowIndex(button)];
            if (!record) return;
            const values = await window.EdunexaUI.form({ heading: 'Edit allocation', fields: [{ name: 'periods_per_week', label: 'Periods per week', value: record.periods.replace(/[^0-9]/g, ''), type: 'number', min: 1 }] });
            if (!values) return;
            editAcademicRecord(button, `/api/v1/teacher-allocations/${record.id}`, { periods_per_week: Number(values.periods_per_week) }, 'Allocation updated.');
        }));
        document.querySelectorAll('[data-academic-toast="Event options opened"]').forEach((button) => button.addEventListener('click', async () => {
            const record = academicData.calendarEvents?.[eventIndex(button)];
            if (!record) return;
            const values = await window.EdunexaUI.form({ heading: 'Edit calendar event', fields: [{ name: 'name', label: 'Event name', value: record.title }] });
            if (!values) return;
            editAcademicRecord(button, `/api/v1/holidays/${record.id}`, values, 'Calendar event updated.');
        }));
        if (academicData.screen === 'classes') addAcademicDelete('table[data-academic-table] tbody tr[data-academic-row]', academicData.classes, '/api/v1/classes', 'class');
        if (academicData.screen === 'sections') addAcademicDelete('table[data-academic-table] tbody tr[data-academic-row]', academicData.sections, '/api/v1/sections', 'section');
        if (academicData.screen === 'subjects') addAcademicDelete('table[data-academic-table] tbody tr[data-academic-row]', academicData.subjects, '/api/v1/subjects', 'subject');
        if (academicData.screen === 'allocation') addAcademicDelete('table[data-academic-table] tbody tr[data-academic-row]', academicData.allocations, '/api/v1/teacher-allocations', 'allocation');

        document.querySelectorAll('.academic-event-list > div:not(.listing-empty)').forEach((item, index) => {
            const record = academicData.calendarEvents?.[index];
            if (!record?.id) return;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'academic-row-action academic-row-action--danger';
            button.textContent = 'Delete';
            button.addEventListener('click', async () => {
                const confirmed = await window.EdunexaUI.confirm({ heading: 'Delete this calendar event?', message: 'This action cannot be undone.', action: 'Delete', danger: true });
                if (!confirmed) return;
                try {
                    await request(`/api/v1/holidays/${record.id}`, 'DELETE');
                    window.location.reload();
                } catch (error) {
                    toast(error.message, 'error');
                }
            });
            item.append(button);
        });
        document.querySelectorAll('[data-academic-toggle]').forEach((button) => button.addEventListener('click', () => {
            const panel = document.getElementById(button.dataset.academicToggle);
            if (!panel) return;
            panel.hidden = !panel.hidden;
            if (!panel.hidden) {
                panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
                panel.querySelector('input, select')?.focus();
            }
        }));

        document.querySelectorAll('[data-academic-create]').forEach((form) => form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const formElement = event.currentTarget;
            const submit = formElement.querySelector('[type="submit"]');
            const payload = Object.fromEntries(new FormData(formElement));
            const type = formElement.dataset.academicCreate;
            const classId = payload.academic_class_id;
            const paths = {
                class: '/api/v1/classes',
                section: `/api/v1/classes/${classId}/sections`,
                subject: '/api/v1/subjects',
                allocation: '/api/v1/teacher-allocations',
            };
            delete payload.academic_class_id;
            if (type === 'section' || type === 'allocation') payload.academic_class_id = Number(classId);
            for (const key of ['academic_year_id', 'class_teacher_id', 'teacher_id', 'capacity', 'maximum_marks', 'periods_per_week']) {
                if (payload[key] === '') {
                    delete payload[key];
                } else if (payload[key] !== undefined) {
                    payload[key] = Number(payload[key]);
                }
            }
            submit.disabled = true;
            try {
                await request(paths[type], 'POST', payload);
                toast(`${type[0].toUpperCase()}${type.slice(1)} saved.`);
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
                submit.disabled = false;
            }
        }));
        document.querySelector('[data-open-academic-year-form]')?.addEventListener('click', () => {
            document.querySelector('[data-academic-year-form]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            document.querySelector('[data-academic-year-create] [name="name"]')?.focus();
        });

        const yearForm = document.querySelector('[data-academic-year-create]');
        yearForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const submit = form.querySelector('[type="submit"]');
            const payload = Object.fromEntries(new FormData(form));
            payload.is_current = form.elements.is_current.checked;
            submit.disabled = true;
            try {
                await request('/api/v1/academic-years', 'POST', payload);
                toast('Academic year created.', 'success');
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
                submit.disabled = false;
            }
        });

        document.querySelectorAll('[data-academic-activate]').forEach((button) => button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                await request(`/api/v1/academic-years/${button.dataset.academicActivate}/activate`, 'POST');
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
                button.disabled = false;
            }
        }));

        document.querySelectorAll('[data-academic-close]').forEach((button) => button.addEventListener('click', async () => {
            const confirmed = await window.EdunexaUI.confirm({ heading: 'Close this academic year?', message: 'Closed academic years cannot be reactivated.', action: 'Close year', danger: true });
            if (!confirmed) return;
            button.disabled = true;
            try {
                await request(`/api/v1/academic-years/${button.dataset.academicClose}/close`, 'POST');
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
                button.disabled = false;
            }
        }));

        const termPanel = document.querySelector('[data-academic-term-panel]');
        const openTermForm = document.querySelector('[data-open-academic-term-form]');
        if (openTermForm && !termPanel) {
            openTermForm.disabled = true;
            openTermForm.title = 'Create an academic year before adding terms.';
        }
        openTermForm?.addEventListener('click', () => {
            if (!termPanel) return;
            termPanel.hidden = false;
            termPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
            termPanel.querySelector('[name="academic_year_id"]')?.focus();
        });
        document.querySelector('[data-academic-term-create]')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const submit = form.querySelector('[type="submit"]');
            submit.disabled = true;
            try {
                await request('/api/v1/academic-terms', 'POST', Object.fromEntries(new FormData(form)));
                toast('Academic term created.', 'success');
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
                submit.disabled = false;
            }
        });

        const holidayPanel = document.querySelector('[data-academic-holiday-panel]');
        document.querySelector('[data-open-holiday-form]')?.addEventListener('click', () => {
            if (!holidayPanel) return;
            holidayPanel.hidden = false;
            holidayPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
            holidayPanel.querySelector('[name="name"]')?.focus();
        });
        document.querySelector('[data-academic-close-holiday]')?.addEventListener('click', () => {
            if (holidayPanel) holidayPanel.hidden = true;
        });
        document.querySelector('[data-academic-holiday-create]')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const submit = form.querySelector('[type="submit"]');
            const payload = Object.fromEntries(new FormData(form));
            for (const key of ['academic_year_id', 'branch_id']) {
                if (payload[key] === '') delete payload[key];
                else if (payload[key] !== undefined) payload[key] = Number(payload[key]);
            }
            submit.disabled = true;
            try {
                await request('/api/v1/holidays', 'POST', payload);
                toast('Calendar event created.', 'success');
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
                submit.disabled = false;
            }
        });

        document.querySelector('[data-academic-curriculum-create]')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const submit = form.querySelector('[type="submit"]');
            const payload = Object.fromEntries(new FormData(form));
            const topics = String(payload.topics || '').split(/\r?\n/).map((title, index) => ({ title: title.trim(), sequence: index + 1 })).filter((topic) => topic.title);
            delete payload.topics;
            if (payload.subject_id === '') delete payload.subject_id;
            payload.academic_year_id = Number(payload.academic_year_id);
            payload.academic_class_id = Number(payload.academic_class_id);
            if (topics.length) payload.topics = topics;
            submit.disabled = true;
            try {
                await request('/api/v1/curriculums', 'POST', payload);
                toast('Curriculum saved.', 'success');
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
                submit.disabled = false;
            }
        });

        const search = document.querySelector('[data-academic-search]');
        const filters = [...document.querySelectorAll('[data-academic-filter]')];
        const rows = [...document.querySelectorAll('[data-academic-row]')];
        const visibleCount = document.querySelector('[data-academic-visible-count]');
        const footerCount = document.querySelector('[data-academic-footer-count]');
        const empty = document.querySelector('[data-academic-empty]');
        const applyFilters = () => {
            const query = (search?.value || '').trim().toLowerCase();
            let visible = 0;
            rows.forEach((row) => {
                const matchesSearch = !query || row.dataset.search.includes(query);
                const matchesFilters = filters.every((filter) => !filter.value || row.dataset[filter.dataset.academicFilter] === filter.value.toLowerCase());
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
        document.querySelector('[data-academic-reset]')?.addEventListener('click', () => {
            if (search) search.value = '';
            filters.forEach((filter) => { filter.value = ''; });
            applyFilters();
        });

        document.querySelectorAll('[data-calendar-view]').forEach((button) => button.addEventListener('click', () => {
            document.querySelectorAll('[data-calendar-view]').forEach((item) => item.classList.toggle('is-active', item === button));
            const grid = document.querySelector('[data-calendar-grid]');
            if (grid) grid.dataset.view = button.dataset.calendarView;
            toast(`${button.textContent} calendar view selected`);
        }));

        const selectAll = document.querySelector('[data-promotion-select-all]');
        const promotionChecks = [...document.querySelectorAll('[data-promotion-student]')];
        const promotionCount = document.querySelector('[data-promotion-count]');
        const updatePromotionCount = () => { if (promotionCount) promotionCount.textContent = promotionChecks.filter((check) => check.checked).length; };
        selectAll?.addEventListener('change', () => { promotionChecks.filter((check) => !check.disabled).forEach((check) => { check.checked = selectAll.checked; }); updatePromotionCount(); });
        promotionChecks.forEach((check) => check.addEventListener('change', updatePromotionCount));
    })();
</script>
@endsection
