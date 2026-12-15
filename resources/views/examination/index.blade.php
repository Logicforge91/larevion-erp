@extends('layouts.edunexa')

@section('title')
Examinations
@endsection
@section('module-class')
erp-2026 school-admin-portal examination-module
@endsection
@section('content')
@switch($screen)
@case('create')
<div class="content school-admin-content examination-content" id="main-content" tabindex="-1" data-examination-workspace data-after-create-url="{{ route('school-admin.examinations.index') }}">
    <div class="exam-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.examinations.index') }}">Examinations</a><span>/</span><strong>Create examination</strong></div>
    <section class="page-heading examination-page-heading">
        <div><div class="eyebrow"><i></i> Examination setup</div><h1>Create examination</h1><p>Configure the assessment scope, dates and marking workflow.</p></div>
        <div class="heading-actions"><a class="btn btn-quiet" href="{{ route('school-admin.examinations.index') }}">Cancel</a><button class="btn btn-primary" type="submit" form="examination-create-form">Save examination</button></div>
    </section>
    <section class="exam-form-layout">
        <article class="module-card exam-form-card">
            <div class="module-card__heading"><div><h2>Assessment details</h2><p>These values are stored for the current academic workspace.</p></div></div>
            <form class="exam-form" id="examination-create-form" data-examination-form>
                <div class="exam-field exam-field--wide"><label for="exam-name">Exam name <span>*</span></label><input id="exam-name" name="name" type="text" placeholder="Enter examination name" maxlength="150" required></div>
                <div class="exam-field"><label for="exam-year">Academic year <span>*</span></label><select id="exam-year" name="academic_year_id" required><option value="">Select academic year</option>@foreach($academicYearRecords as $year)<option value="{{ $year['id'] }}" @selected($year['is_current'])>{{ $year['name'] }}@if($year['is_current']) (Current)@endif</option>@endforeach</select></div>
                <div class="exam-field"><label for="exam-start">Start date <span>*</span></label><input id="exam-start" name="starts_on" type="date" required></div>
                <div class="exam-field"><label for="exam-end">End date <span>*</span></label><input id="exam-end" name="ends_on" type="date" required></div>
                <div class="exam-field exam-field--wide"><label for="exam-classes">Classes <span>*</span></label><select id="exam-classes" name="academic_class_ids[]" multiple size="4" required>@forelse($classRecords as $class)<option value="{{ $class['id'] }}">{{ $class['name'] }}</option>@empty<option disabled>No active classes configured</option>@endforelse</select><small>Select every class that will sit this examination.</small></div>
                <div class="exam-field exam-field--wide"><label for="exam-subjects">Subjects <span>*</span></label><select id="exam-subjects" name="subject_ids[]" multiple size="6" required>@forelse($subjectRecords as $subject)<option value="{{ $subject['id'] }}" data-maximum-marks="{{ $subject['maximum_marks'] }}">{{ $subject['name'] }} ({{ $subject['maximum_marks'] }} marks)</option>@empty<option disabled>No active subjects configured</option>@endforelse</select><small>Each selected subject uses its configured maximum mark.</small></div>
                <div class="exam-form-actions"><button class="btn btn-quiet" type="submit" data-exam-submit-form>Save draft</button><button class="btn btn-primary" type="submit" data-exam-submit-form>Save and continue</button></div>
            </form>
        </article>
    </section>
</div>
@break
@case('dashboard')
<div class="content school-admin-content examination-content dashboard-overview" id="main-content" tabindex="-1">
    <div class="exam-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.examinations.index') }}">Examinations</a><span>/</span><strong>Exam dashboard</strong></div>
    <section class="page-heading examination-page-heading"><div><div class="eyebrow"><i></i> Examination management</div><h1>Exam dashboard</h1><p>Plan assessments, validate marks and publish results from one workspace.</p></div><div class="heading-actions"><a class="btn btn-quiet" href="{{ route('school-admin.examinations.screen', ['screen' => 'performance']) }}"><svg class="icon icon-sm"><use href="#icon-chart"/></svg> Performance report</a><a class="btn btn-primary" href="{{ route('school-admin.examinations.screen', ['screen' => 'create']) }}"><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Create examination</a></div></section>

    <section class="exam-stat-grid" aria-label="Examination summary"><article><span class="exam-stat-icon indigo"><svg class="icon"><use href="#icon-calendar"/></svg></span><div><strong>{{ $examSummary['upcoming'] }}</strong><small>Upcoming exams</small><em>From examination records</em></div></article><article><span class="exam-stat-icon orange"><svg class="icon"><use href="#icon-report"/></svg></span><div><strong>{{ $examSummary['pending'] }}</strong><small>Marks pending</small><em>From marks records</em></div></article><article><span class="exam-stat-icon green"><svg class="icon"><use href="#icon-check"/></svg></span><div><strong>{{ $examSummary['published'] }}</strong><small>Published results</small><em>{{ $academicYear }}</em></div></article><article><span class="exam-stat-icon blue"><svg class="icon"><use href="#icon-users"/></svg></span><div><strong>{{ $examSummary['students'] }}</strong><small>Students in scope</small><em>From student records</em></div></article></section>

    <section class="exam-dashboard-grid"><article class="module-card exam-list-card"><div class="module-card__heading"><div><h2>Upcoming exams</h2><p>Scheduled assessments and completion status.</p></div><a class="exam-text-link" href="{{ route('school-admin.examinations.screen', ['screen' => 'timetable']) }}">View timetable <svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a></div><div class="exam-list">@forelse ($upcomingExams as $exam)<div class="exam-list-row"><span class="exam-date-tile"><b>{{ date('d', strtotime($exam['date'])) }}</b><small>{{ date('M', strtotime($exam['date'])) }}</small></span><div class="exam-list-copy"><strong>{{ $exam['name'] }}</strong><small>{{ $exam['class'] }} Â· {{ $exam['duration'] }}</small></div><div class="exam-list-meta"><x-ui.badge :status="$exam['tone']">{{ $exam['status'] }}</x-ui.badge><small>{{ $exam['date'] }}</small></div></div>@empty<div class="listing-empty"><strong>No upcoming exams</strong><span>Scheduled examinations will appear here.</span></div>@endforelse</div><div class="exam-card-footer"><span>Academic year: {{ $academicYear }}</span><a href="{{ route('school-admin.examinations.screen', ['screen' => 'create']) }}">Add assessment <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></div></article>
        <article class="module-card exam-list-card"><div class="module-card__heading"><div><h2>Pending marks</h2><p>Teacher submissions that need attention.</p></div><a class="exam-text-link" href="{{ route('school-admin.examinations.screen', ['screen' => 'marks']) }}">Open marks entry <svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a></div><div class="exam-list">@foreach ($pendingMarks as $item)<div class="exam-list-row exam-list-row--compact"><span class="exam-round-icon {{ $item['tone'] }}"><svg class="icon icon-sm"><use href="#icon-report"/></svg></span><div class="exam-list-copy"><strong>{{ $item['subject'] }}</strong><small>{{ $item['exam'] }} Â· {{ $item['classes'] }}</small></div><div class="exam-list-meta"><b>{{ $item['pending'] }}</b><small class="exam-due exam-due--{{ $item['tone'] }}">{{ $item['due'] }}</small></div></div>@endforeach</div><div class="exam-card-footer"><span>Marks are submitted by subject teachers.</span><a href="{{ route('school-admin.examinations.screen', ['screen' => 'verification']) }}">Review submissions <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></div></article></section>

    <section class="module-card exam-list-card exam-published-card"><div class="module-card__heading"><div><h2>Published results</h2><p>Recently published result batches available to students and parents.</p></div><a class="exam-text-link" href="{{ route('school-admin.examinations.screen', ['screen' => 'publishing']) }}">Manage publishing <svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a></div><div class="exam-published-grid">@foreach ($publishedResults as $result)<div class="exam-published-item"><span class="exam-round-icon green"><svg class="icon icon-sm"><use href="#icon-check"/></svg></span><div><strong>{{ $result['name'] }}</strong><small>{{ $result['classes'] }} Â· {{ $result['students'] }} students</small><span>Published {{ $result['published'] }}</span></div><x-ui.badge :status="$result['tone']">{{ $result['status'] }}</x-ui.badge></div>@endforeach</div></section>
</div>
@break
@case('grades')
<div class="content school-admin-content examination-content" id="main-content" tabindex="-1">
    <div class="exam-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.examinations.index') }}">Examinations</a><span>/</span><strong>Grade setup</strong></div>
    <section class="page-heading examination-page-heading"><div><div class="eyebrow"><i></i> Assessment settings</div><h1>Grade setup</h1><p>Define score ranges, grade points and reusable report card remarks.</p></div><div class="heading-actions"><button class="btn btn-quiet" type="button" data-exam-toast="Grade setup imported"><svg class="icon icon-sm"><use href="#icon-upload"/></svg> Import grading scale</button><button class="btn btn-primary" type="button" data-exam-toast="Grade scale saved"><svg class="icon icon-sm"><use href="#icon-check"/></svg> Save changes</button></div></section>
    <section class="exam-grade-layout"><article class="module-card exam-table-card"><div class="module-card__heading"><div><h2>{{ $academicYear }} Â· Grading scale</h2><p>School-configured grades applied to report cards.</p></div><x-ui.badge status="information">{{ count($grades) }} bands</x-ui.badge></div><div class="exam-table-wrap"><table class="data-table exam-table grade-table"><thead><tr><th>Grade</th><th>Marks range</th><th>Minimum</th><th>Maximum</th><th>Grade points</th><th>Default remark</th><th></th></tr></thead><tbody>@forelse ($grades as $grade)<tr><td><span class="exam-grade-pill exam-grade-pill--{{ strtolower(str_replace('+', 'plus', $grade['grade'])) }}">{{ $grade['grade'] }}</span></td><td><strong>{{ $grade['range'] }}</strong></td><td>{{ $grade['min'] }}</td><td>{{ $grade['max'] }}</td><td>{{ $grade['points'] }}</td><td>{{ $grade['remark'] }}</td><td><button class="exam-icon-button" type="button" data-exam-toast="Grade row edit opened" aria-label="Edit grade {{ $grade['grade'] }}"><svg class="icon icon-sm"><use href="#icon-settings"/></svg></button></td></tr>@empty<tr><td colspan="7">No grading bands configured.</td></tr>@endforelse</tbody></table></div></article><aside class="module-card exam-grade-editor"><div class="module-card__heading"><div><h2>Add grade band</h2><p>Create a school-specific range.</p></div></div><form class="exam-form"><div class="exam-field"><label for="grade-name">Grade</label><input id="grade-name" type="text" placeholder="e.g. A+"></div><div class="exam-form-two"><div class="exam-field"><label for="grade-min">Minimum mark</label><input id="grade-min" type="number" placeholder="Minimum"></div><div class="exam-field"><label for="grade-max">Maximum mark</label><input id="grade-max" type="number" placeholder="Maximum"></div></div><div class="exam-field"><label for="grade-points">Grade points</label><input id="grade-points" type="number" step="0.1" placeholder="Points"></div><div class="exam-field"><label for="grade-remark">Default remark</label><input id="grade-remark" type="text" placeholder="Remark"></div><button class="btn btn-primary" type="button" data-exam-toast="Grade band added">Add grade band</button></form><div class="exam-grade-note"><svg class="icon icon-sm"><use href="#icon-report"/></svg><span>Ranges must cover the configured marks scale without overlaps or gaps.</span></div></aside></section>
</div>
@break
@case('marks')
<div class="content school-admin-content examination-content" id="main-content" tabindex="-1" data-examination-workspace data-mark-exam-id="{{ $markContext['exam_id'] ?? '' }}">
    <div class="exam-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.examinations.index') }}">Examinations</a><span>/</span><strong>Marks entry</strong></div>
    <section class="page-heading examination-page-heading">
        <div><div class="eyebrow"><i></i> Assessment workflow</div><h1>Marks entry</h1><p>Enter marks for the latest examination and save them to the verification queue.</p></div>
        <div class="heading-actions"><button class="btn btn-primary" type="button" data-save-marks @disabled(empty($markContext['exam_id']))><svg class="icon icon-sm"><use href="#icon-check"/></svg> Save draft</button></div>
    </section>
    @if ($markContext['exam_id'])
        <section class="exam-filter-card exam-mark-context"><div><span class="exam-filter-label">Examination</span><strong>{{ $markContext['exam_name'] }}</strong></div><div><span class="exam-filter-label">Subjects</span><strong>{{ count($markContext['subjects']) }}</strong></div><div><span class="exam-filter-label">Students</span><strong>{{ count($markContext['students']) }}</strong></div><span class="exam-filter-status"><i></i> Marks are saved to the current workspace</span></section>
        <div class="exam-validation-banner" data-marks-validation><span><svg class="icon icon-sm"><use href="#icon-warning"/></svg></span><div><strong data-validation-title>Check marks before submitting</strong><small data-validation-message>Blank values remain in draft. Every entered value must stay within its subject maximum.</small></div><button type="button" data-focus-invalid>Review field</button></div>
        <section class="module-card exam-table-card exam-marks-card">
            <div class="module-card__heading"><div><h2>Student marks</h2><p>Enter a value within each subject maximum. Blank values are stored as missing.</p></div><span class="exam-required-note"><i></i> Maximum mark: {{ $markContext['max_marks'] }}</span></div>
            <div class="exam-table-wrap"><table class="data-table exam-table marks-table"><thead><tr><th>Student</th><th>Roll</th>@foreach ($markContext['subjects'] as $subject)<th>{{ $subject['name'] }}<small>/ {{ $subject['maximum_marks'] }}</small></th>@endforeach<th>Total</th><th>Grade</th></tr></thead><tbody>@forelse ($markContext['students'] as $student)<tr data-mark-row><td><div class="exam-student"><span class="school-avatar">{{ $student['initials'] }}</span><span><strong>{{ $student['name'] }}</strong><small>{{ $student['class'] }}</small></span></div></td><td>{{ $student['roll'] }}</td>@foreach ($markContext['subjects'] as $subject)<td><label class="mark-input-wrap"><input type="number" min="0" max="{{ $subject['maximum_marks'] }}" step="0.01" value="{{ $student['marks'][(string) $subject['id']] ?? '' }}" placeholder="â€”" data-mark-input data-student-id="{{ $student['id'] }}" data-exam-subject-id="{{ $subject['id'] }}" data-exam-assessment-id="{{ $subject['assessment_id'] }}" data-mark-maximum="{{ $subject['maximum_marks'] }}" aria-label="{{ $subject['name'] }} mark for {{ $student['name'] }}"><small data-mark-error></small></label></td>@endforeach<td><strong data-mark-total>â€”</strong><small class="exam-table-muted">/ {{ $markContext['max_marks'] }}</small></td><td><span class="exam-grade-pill" data-mark-grade>â€”</span></td></tr>@empty<tr><td colspan="{{ count($markContext['subjects']) + 4 }}">No active students are available for this examination.</td></tr>@endforelse</tbody></table></div>
            <div class="exam-table-footer"><span><svg class="icon icon-sm"><use href="#icon-check"/></svg> Changes are saved through the examination API.</span><div><button class="btn btn-quiet" type="button" data-save-marks>Save draft</button><button class="btn btn-primary" type="button" data-submit-marks>Submit for verification</button></div></div>
        </section>
    @else
        <section class="module-card exam-table-card"><div class="listing-empty"><strong>Create an examination first</strong><span>Once an examination has subjects and students, its mark register will appear here.</span><a class="btn btn-primary" href="{{ route('school-admin.examinations.screen', ['screen' => 'create']) }}">Create examination</a></div></section>
    @endif
</div>
@break
@case('performance')
<div class="content school-admin-content examination-content" id="main-content" tabindex="-1">
    <div class="exam-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.examinations.index') }}">Examinations</a><span>/</span><strong>Performance report</strong></div>
    <section class="page-heading examination-page-heading"><div><div class="eyebrow"><i></i> Analytics &amp; insights</div><h1>Performance report</h1><p>Understand subject outcomes from published result records.</p></div><button class="btn btn-primary" type="button">Export report</button></section>
    <section class="exam-stat-grid exam-performance-stats"><article><span class="exam-stat-icon indigo"><svg class="icon"><use href="#icon-chart"/></svg></span><div><strong>â€”</strong><small>Overall average</small><em>No published results</em></div></article><article><span class="exam-stat-icon green"><svg class="icon"><use href="#icon-check"/></svg></span><div><strong>â€”</strong><small>Pass rate</small><em>No published results</em></div></article><article><span class="exam-stat-icon blue"><svg class="icon"><use href="#icon-users"/></svg></span><div><strong>{{ count($performanceStudents) }}</strong><small>Students assessed</small><em>Current scope</em></div></article></section>
    <section class="exam-performance-layout"><article class="module-card exam-chart-card"><div class="module-card__heading"><h2>Subject-wise performance</h2></div><div class="listing-empty"><strong>No performance data available</strong><span>Publish marks to calculate subject averages and pass rates.</span></div></article><article class="module-card exam-insight-card"><div class="module-card__heading"><h2>Key insights</h2></div><div class="listing-empty"><strong>No insights available</strong><span>Insights are generated from published result records.</span></div></article></section>
    <section class="module-card exam-table-card"><div class="module-card__heading"><h2>Student-wise performance</h2></div><div class="exam-table-wrap"><table class="data-table exam-table"><thead><tr><th>Student</th><th>Average</th><th>Attendance</th><th>Rank</th><th>Trend</th></tr></thead><tbody>@forelse($performanceStudents as $student)<tr><td>{{ $student['name'] }}</td><td>{{ $student['average'] }}</td><td>{{ $student['attendance'] }}</td><td>{{ $student['rank'] }}</td><td>{{ $student['trend'] }}</td></tr>@empty<tr><td colspan="5">No student performance records found.</td></tr>@endforelse</tbody></table></div></section>
</div>
@break
@case('publishing')
<div class="content school-admin-content examination-content" id="main-content" tabindex="-1" data-examination-workspace>
    <div class="exam-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.examinations.index') }}">Examinations</a><span>/</span><strong>Result publishing</strong></div>
    <section class="page-heading examination-page-heading">
        <div><div class="eyebrow"><i></i> Results workflow</div><h1>Result publishing</h1><p>Preview, approve and publish verified results.</p></div>
        <div class="heading-actions"><a class="btn btn-quiet" href="{{ route('school-admin.examinations.screen', ['screen' => 'report-card']) }}">Preview report card</a></div>
    </section>
    <section class="exam-publishing-layout">
        <article class="module-card exam-publish-list">
            <div class="module-card__heading"><div><h2>Result batches</h2><p>Each batch moves through preview, approval and publishing.</p></div></div>
            @forelse($publishBatches as $batch)
                <div class="exam-batch" data-publish-batch>
                    <div><strong>{{ $batch['exam'] }}</strong><span>{{ $batch['status'] }}</span></div>
                    <div class="exam-row-actions"><button type="button" data-publish-action="preview" data-exam-id="{{ $batch['id'] }}">Preview</button>@if (in_array($batch['status'], ['Results calculated', 'Calculated'], true))<button type="button" data-publish-action="approval" data-exam-id="{{ $batch['id'] }}">Approve</button>@elseif ($batch['status'] === 'Approved')<button type="button" data-publish-action="publish" data-exam-id="{{ $batch['id'] }}">Publish</button>@endif</div>
                </div>
            @empty
                <div class="listing-empty"><strong>No result batches found</strong><span>Verified result batches will appear here after marks are calculated.</span></div>
            @endforelse
        </article>
        <aside class="module-card exam-publish-preview"><div class="module-card__heading"><h2>Publishing checklist</h2></div><div class="listing-empty"><strong>Use Preview before approval</strong><span>Results can be approved only after all verified marks are calculated.</span></div></aside>
    </section>
</div>
@break
@case('report-card')
<div class="content school-admin-content examination-content exam-report-page" id="main-content" tabindex="-1">
    <div class="exam-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.examinations.index') }}">Examinations</a><span>/</span><strong>Report card</strong></div>
    <section class="page-heading examination-page-heading"><div><div class="eyebrow"><i></i> Student result</div><h1>Report card</h1><p>Preview the branded report card before publishing it to the student portal.</p></div><div class="heading-actions"><button class="btn btn-quiet" type="button">Print</button><button class="btn btn-primary" type="button">Download PDF</button></div></section>
    <section class="exam-report-toolbar"><label>Student<select><option>{{ $reportCard['student'] }} Â· {{ $reportCard['admission'] }}</option>@foreach($students as $student)<option>{{ $student['name'] }} Â· {{ $student['admission'] }}</option>@endforeach</select></label><span><i></i> Preview mode</span></section>
    <article class="report-card-preview" data-report-card><header><div class="report-school-mark">{{ strtoupper(substr($school->name ?: 'S', 0, 1)) }}</div><div><h2>{{ $school->name }}</h2><p>Academic performance report Â· {{ $reportCard['term'] }}</p><small>{{ $school->address ?: 'Address not configured' }} Â· {{ $school->email ?: 'Contact not configured' }}</small></div><div class="report-card-label">REPORT<br><strong>CARD</strong></div></header><section class="report-student-summary"><div><span>Student</span><strong>{{ $reportCard['student'] }}</strong><small>{{ $reportCard['admission'] }}</small></div><div><span>Class &amp; section</span><strong>{{ $reportCard['class'] }}</strong><small>{{ $academicYear }}</small></div><div><span>Overall grade</span><strong class="report-grade">{{ $reportCard['grade'] }}</strong><small>{{ $reportCard['overall'] }} average</small></div><div><span>Class rank</span><strong>{{ $reportCard['rank'] }}</strong><small>Attendance {{ $reportCard['attendance'] }}</small></div></section><section class="report-card-section"><div class="report-section-heading"><div><h3>Subject performance</h3><p>Marks, grades and teacher remarks</p></div></div><table><thead><tr><th>Subject</th><th>Marks</th><th>Grade</th><th>Remark</th></tr></thead><tbody>@forelse ($reportCard['marks'] as $mark)<tr><td>{{ $mark['subject'] }}</td><td>{{ $mark['score'] }} / {{ $mark['max'] }}</td><td>{{ $mark['grade'] }}</td><td>{{ $mark['remark'] }}</td></tr>@empty<tr><td colspan="4">No published marks found.</td></tr>@endforelse</tbody></table></section><section class="report-card-remark"><span>Principalâ€™s remark</span><p>{{ $reportCard['principalRemark'] }}</p></section></article>
</div>
@break
@case('timetable')
<div class="content school-admin-content examination-content" id="main-content" tabindex="-1">
    <div class="exam-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.examinations.index') }}">Examinations</a><span>/</span><strong>Exam timetable</strong></div>
    <section class="page-heading examination-page-heading"><div><div class="eyebrow"><i></i> Examination setup</div><h1>Exam timetable</h1><p>Schedule papers with room, duration and invigilator coverage.</p></div><div class="heading-actions"><button class="btn btn-quiet" type="button">Preview</button><button class="btn btn-primary" type="button">Add session</button></div></section>
    <section class="exam-filter-card"><label>Academic year<select><option>{{ $academicYear }}</option>@foreach($academicYearOptions as $year)<option>{{ $year }}</option>@endforeach</select></label><label>Class<select><option>All classes</option>@foreach($classOptions as $class)<option>{{ $class }}</option>@endforeach</select></label><span class="exam-filter-status"><i></i> {{ count($timetableRows) }} sessions</span></section>
    <section class="module-card exam-table-card"><div class="module-card__heading"><div><h2>Scheduled papers</h2><p>Timetable sessions are loaded from examination records.</p></div></div><div class="exam-table-wrap"><table class="data-table exam-table"><thead><tr><th>Date</th><th>Time</th><th>Subject</th><th>Class</th><th>Duration</th><th>Room</th><th>Status</th></tr></thead><tbody>@forelse ($timetableRows as $row)<tr><td>{{ $row['date'] }}</td><td>{{ $row['time'] }}</td><td>{{ $row['subject'] }}</td><td>{{ $row['class'] }}</td><td>{{ $row['duration'] }}</td><td>{{ $row['room'] }}</td><td>{{ $row['status'] }}</td></tr>@empty<tr><td colspan="7">No timetable sessions found.</td></tr>@endforelse</tbody></table></div></section>
</div>
@break
@case('verification')
<div class="content school-admin-content examination-content" id="main-content" tabindex="-1" data-examination-workspace>
    <div class="exam-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.examinations.index') }}">Examinations</a><span>/</span><strong>Marks verification</strong></div>
    <section class="page-heading examination-page-heading">
        <div><div class="eyebrow"><i></i> Assessment workflow</div><h1>Marks verification</h1><p>Review teacher submissions before results are made visible to families.</p></div>
        <div class="heading-actions"><button class="btn btn-quiet" type="button" data-exam-toast="Verification report export is not available yet"><svg class="icon icon-sm"><use href="#icon-download"/></svg> Export review</button><button class="btn btn-primary" type="button" data-verify-selected><svg class="icon icon-sm"><use href="#icon-check"/></svg> Verify selected</button></div>
    </section>
    <section class="exam-review-stats"><article><strong>{{ collect($verificationRows)->where('verification_status', 'pending')->count() }}</strong><span>Pending review</span><em>Needs action</em></article><article><strong>{{ collect($verificationRows)->where('verification_status', 'verified')->count() }}</strong><span>Verified marks</span><em>Ready for results</em></article><article><strong>{{ collect($verificationRows)->where('verification_status', 'rejected')->count() }}</strong><span>Rejected marks</span><em>Returned to teacher</em></article><article><strong>{{ count($verificationRows) > 0 ? round(collect($verificationRows)->where('verification_status', 'verified')->count() * 100 / count($verificationRows)) : 0 }}%</strong><span>Completion</span><em>Calculated from records</em></article></section>
    <section class="module-card exam-table-card">
        <div class="exam-toolbar"><div class="exam-filter-inline"><label>Status<select data-verification-filter><option value="">All statuses</option><option value="pending">Pending review</option><option value="verified">Verified</option><option value="rejected">Rejected</option></select></label></div><div class="exam-toolbar-actions"><button class="btn btn-quiet" type="button" data-exam-toast="Advanced filters are not available yet"><svg class="icon icon-sm"><use href="#icon-settings"/></svg> Advanced filters</button><span>{{ count($verificationRows) }} records</span></div></div>
        <div class="exam-table-wrap"><table class="data-table exam-table verification-table"><thead><tr><th><input type="checkbox" aria-label="Select all marks" data-verification-select-all></th><th>Student</th><th>Examination</th><th>Subject</th><th>Marks</th><th>Submitted</th><th>Status</th><th>Action</th></tr></thead><tbody>@forelse ($verificationRows as $row)<tr data-verification-row data-status="{{ $row['verification_status'] }}"><td><input type="checkbox" aria-label="Select {{ $row['student'] }} {{ $row['subject'] }}" data-verification-checkbox data-exam-id="{{ $row['exam_id'] }}" data-exam-subject-id="{{ $row['exam_subject_id'] }}" @disabled($row['verification_status'] !== 'pending')></td><td><strong>{{ $row['student'] }}</strong></td><td>{{ $row['exam'] }}</td><td>{{ $row['subject'] }}</td><td><strong>{{ $row['marks'] }}</strong></td><td>{{ $row['submitted'] }}</td><td><x-ui.badge :status="$row['tone']">{{ $row['status'] }}</x-ui.badge></td><td><div class="exam-row-actions"><button type="button" data-exam-toast="Detailed review is not available yet">Review</button>@if ($row['verification_status'] === 'pending')<button type="button" data-verify-mark data-exam-id="{{ $row['exam_id'] }}" data-exam-subject-id="{{ $row['exam_subject_id'] }}">Verify</button>@endif</div></td></tr>@empty<tr><td colspan="8">No marks submitted for verification.</td></tr>@endforelse</tbody></table></div>
        <div class="exam-table-footer"><span>Verification locks the mark from teacher edits.</span><div><button class="btn btn-quiet" type="button" data-reject-selected>Reject selected</button><button class="btn btn-primary" type="button" data-verify-selected>Verify selected</button></div></div>
    </section>
</div>
@break
@endswitch
<script>
    (() => {
        const workspace = document.querySelector('[data-examination-workspace]');
        if (!workspace) return;

        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

        const request = async (path, method = 'GET', payload = null) => {
            const apiToken = document.querySelector('meta[name="api-token"]')?.content;
            const response = await fetch(path, {
                method,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    ...(apiToken ? { Authorization: `Bearer ${apiToken}` } : {}),
                },
                body: payload ? JSON.stringify(payload) : undefined,
            });
            const result = await window.EdunexaUI.readApiResponse(response, 'The examination request failed.');
            return result.data;
        };

        const setBusy = (button, busy) => {
            if (!button) return;
            button.disabled = busy;
            button.dataset.originalLabel ??= button.textContent.trim();
            if (busy) button.textContent = 'Savingâ€¦';
            else button.textContent = button.dataset.originalLabel;
        };

        const slugify = (value) => value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');

        const examinationForm = document.querySelector('[data-examination-form]');
        examinationForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const submit = event.submitter || form.querySelector('[data-exam-submit-form]');
            const classOptions = [...form.querySelectorAll('[name="academic_class_ids[]"] option:checked')];
            const subjectOptions = [...form.querySelectorAll('[name="subject_ids[]"] option:checked')];
            if (!classOptions.length || !subjectOptions.length) {
                toast('Select at least one class and one subject.');
                return;
            }

            const name = form.elements.name.value.trim();
            const startsOn = form.elements.starts_on.value;
            const codeBase = slugify(name).slice(0, 38) || 'examination';
            const subjects = classOptions.flatMap((classOption) => subjectOptions.map((subjectOption, subjectIndex) => ({
                subject_id: Number(subjectOption.value),
                academic_class_id: Number(classOption.value),
                maximum_marks: Number(subjectOption.dataset.maximumMarks || 100),
                minimum_marks: 0,
                sort_order: subjectIndex,
            })));
            const payload = {
                name,
                code: `${codeBase}-${Date.now().toString().slice(-10)}`.slice(0, 50),
                academic_year_id: Number(form.elements.academic_year_id.value),
                starts_on: startsOn,
                ends_on: form.elements.ends_on.value,
                subjects,
            };
            setBusy(submit, true);
            try {
                await request('/api/v1/exams', 'POST', payload);
                toast('Examination saved.', 'success');
                window.setTimeout(() => { window.location.href = workspace.dataset.afterCreateUrl || '/workspace/modules/examinations'; }, 350);
            } catch (error) {
                toast(error.message, 'error');
                setBusy(submit, false);
            }
        });

        const gradeFor = (score) => {
            if (score >= 90) return 'A+';
            if (score >= 80) return 'A';
            if (score >= 70) return 'B';
            if (score >= 60) return 'C';
            if (score >= 50) return 'D';
            return 'F';
        };

        const markRows = [...document.querySelectorAll('[data-mark-row]')];
        const markInputs = [...document.querySelectorAll('[data-mark-input]')];
        const updateMarkRow = (row) => {
            const inputs = [...row.querySelectorAll('[data-mark-input]')];
            let total = 0;
            let complete = inputs.length > 0;
            inputs.forEach((input) => {
                const value = input.value.trim();
                const maximum = Number(input.dataset.markMaximum || input.max || 0);
                const error = input.closest('.mark-input-wrap')?.querySelector('[data-mark-error]');
                input.classList.remove('is-invalid');
                if (error) error.textContent = '';
                if (value === '') {
                    complete = false;
                    return;
                }
                const score = Number(value);
                if (!Number.isFinite(score) || score < 0 || score > maximum) {
                    input.classList.add('is-invalid');
                    if (error) error.textContent = `0â€“${maximum}`;
                    complete = false;
                    return;
                }
                total += score;
            });
            const totalNode = row.querySelector('[data-mark-total]');
            const gradeNode = row.querySelector('[data-mark-grade]');
            const maximum = inputs.reduce((sum, input) => sum + Number(input.dataset.markMaximum || input.max || 0), 0);
            if (totalNode) totalNode.textContent = complete ? String(Number(total.toFixed(2))) : 'â€”';
            if (gradeNode) gradeNode.textContent = complete && maximum > 0 ? gradeFor((total / maximum) * 100) : 'â€”';
            return { complete, invalid: inputs.some((input) => input.classList.contains('is-invalid')) };
        };

        const updateValidation = () => {
            const validation = document.querySelector('[data-marks-validation]');
            if (!validation || !markInputs.length) return;
            const missing = markInputs.filter((input) => input.value.trim() === '').length;
            const invalid = markInputs.filter((input) => input.classList.contains('is-invalid')).length;
            const title = validation.querySelector('[data-validation-title]');
            const message = validation.querySelector('[data-validation-message]');
            if (invalid) {
                if (title) title.textContent = `${invalid} mark${invalid === 1 ? '' : 's'} need correction`;
                if (message) message.textContent = 'Correct highlighted values before saving this register.';
            } else if (missing) {
                if (title) title.textContent = `${missing} mark${missing === 1 ? '' : 's'} still missing`;
                if (message) message.textContent = 'Save draft to keep missing values, or complete every mark before submitting.';
            } else {
                if (title) title.textContent = 'All marks are complete';
                if (message) message.textContent = 'The register is ready for verification.';
            }
        };

        markRows.forEach((row) => {
            row.querySelectorAll('[data-mark-input]').forEach((input) => input.addEventListener('input', () => {
                updateMarkRow(row);
                updateValidation();
            }));
            updateMarkRow(row);
        });
        updateValidation();

        document.querySelectorAll('[data-focus-invalid]').forEach((button) => button.addEventListener('click', () => {
            const invalid = markInputs.find((input) => input.classList.contains('is-invalid')) || markInputs.find((input) => input.value.trim() === '');
            invalid?.focus();
        }));

        const saveMarks = async (submitForVerification = false) => {
            const examId = workspace.dataset.markExamId;
            if (!examId || !markInputs.length) {
                throw new Error('There are no marks available to save.');
            }
            const states = markRows.map(updateMarkRow);
            updateValidation();
            if (states.some((state) => state.invalid)) {
                throw new Error('Correct the highlighted marks before saving.');
            }
            if (submitForVerification && states.some((state) => !state.complete)) {
                throw new Error('Complete every mark before submitting for verification.');
            }
            const marks = markInputs.map((input) => ({
                exam_subject_id: Number(input.dataset.examSubjectId),
                exam_assessment_id: Number(input.dataset.examAssessmentId),
                student_id: Number(input.dataset.studentId),
                marks: input.value.trim() === '' ? null : Number(input.value),
                status: input.value.trim() === '' ? 'missing' : 'entered',
            }));
            await request(`/api/v1/exams/${examId}/marks/bulk`, 'POST', { marks });
        };

        document.querySelectorAll('[data-save-marks]').forEach((button) => button.addEventListener('click', async () => {
            setBusy(button, true);
            try {
                await saveMarks();
                toast('Marks draft saved.', 'success');
                window.setTimeout(() => window.location.reload(), 350);
            } catch (error) {
                toast(error.message, 'error');
                setBusy(button, false);
            }
        }));
        document.querySelectorAll('[data-submit-marks]').forEach((button) => button.addEventListener('click', async () => {
            setBusy(button, true);
            try {
                await saveMarks(true);
                toast('Marks submitted for verification.', 'success');
                window.setTimeout(() => window.location.reload(), 350);
            } catch (error) {
                toast(error.message, 'error');
                setBusy(button, false);
            }
        }));

        const applyVerificationFilter = () => {
            const filter = document.querySelector('[data-verification-filter]')?.value || '';
            document.querySelectorAll('[data-verification-row]').forEach((row) => { row.hidden = Boolean(filter && row.dataset.status !== filter); });
        };
        document.querySelector('[data-verification-filter]')?.addEventListener('change', applyVerificationFilter);
        document.querySelector('[data-verification-select-all]')?.addEventListener('change', (event) => {
            document.querySelectorAll('[data-verification-checkbox]:not(:disabled)').forEach((checkbox) => { checkbox.checked = event.currentTarget.checked; });
        });

        const verifySelection = async (status, checkboxes) => {
            const groups = new Map();
            checkboxes.forEach((checkbox) => {
                const key = `${checkbox.dataset.examId}:${checkbox.dataset.examSubjectId}`;
                groups.set(key, { examId: checkbox.dataset.examId, examSubjectId: checkbox.dataset.examSubjectId });
            });
            if (!groups.size) throw new Error('Select at least one pending mark.');
            for (const group of groups.values()) {
                await request(`/api/v1/exams/${group.examId}/marks/verify`, 'POST', { exam_subject_id: Number(group.examSubjectId), status });
            }
        };

        document.querySelectorAll('[data-verify-selected]').forEach((button) => button.addEventListener('click', async () => {
            const checkboxes = [...document.querySelectorAll('[data-verification-checkbox]:checked')];
            setBusy(button, true);
            try {
                await verifySelection('verified', checkboxes);
                toast('Selected mark batches verified.', 'success');
                window.setTimeout(() => window.location.reload(), 350);
            } catch (error) {
                toast(error.message, 'error');
                setBusy(button, false);
            }
        }));
        document.querySelectorAll('[data-reject-selected]').forEach((button) => button.addEventListener('click', async () => {
            const checkboxes = [...document.querySelectorAll('[data-verification-checkbox]:checked')];
            setBusy(button, true);
            try {
                await verifySelection('rejected', checkboxes);
                toast('Selected mark batches rejected.', 'success');
                window.setTimeout(() => window.location.reload(), 350);
            } catch (error) {
                toast(error.message, 'error');
                setBusy(button, false);
            }
        }));
        document.querySelectorAll('[data-verify-mark]').forEach((button) => button.addEventListener('click', async () => {
            setBusy(button, true);
            try {
                await request(`/api/v1/exams/${button.dataset.examId}/marks/verify`, 'POST', { exam_subject_id: Number(button.dataset.examSubjectId), status: 'verified' });
                toast('Mark batch verified.', 'success');
                window.setTimeout(() => window.location.reload(), 350);
            } catch (error) {
                toast(error.message, 'error');
                setBusy(button, false);
            }
        }));

        document.querySelectorAll('[data-exam-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.examToast)));
        document.querySelectorAll('[data-exam-print]').forEach((button) => button.addEventListener('click', () => window.print()));
        document.querySelectorAll('[data-download-report-card]').forEach((button) => button.addEventListener('click', () => { toast('Report card PDF prepared for download'); window.setTimeout(() => window.print(), 250); }));

        document.querySelectorAll('[data-publish-action]').forEach((button) => button.addEventListener('click', async () => {
            const examId = button.dataset.examId;
            const action = button.dataset.publishAction;
            if (!examId) return;
            const paths = {
                preview: `/api/v1/exams/${examId}/results/preview`,
                approval: `/api/v1/exams/${examId}/results/approve`,
                publish: `/api/v1/exams/${examId}/results/publish`,
            };
            setBusy(button, true);
            try {
                await request(paths[action], action === 'preview' ? 'GET' : 'POST');
                toast(action === 'preview' ? 'Result preview loaded.' : action === 'approval' ? 'Approval completed.' : 'Results published.');
                if (action !== 'preview') window.setTimeout(() => window.location.reload(), 350);
            } catch (error) {
                toast(error.message, 'error');
                setBusy(button, false);
            }
        }));
    })();
</script>
@endsection
