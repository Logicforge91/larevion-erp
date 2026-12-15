@extends('layouts.edunexa')

@section('title')
Student Attendance
@endsection
@section('module-class')
erp-2026 school-admin-portal attendance-module
@endsection
@section('content')
@switch($screen)
@case('corrections')
<div class="content school-admin-content attendance-content attendance-extra-content" id="main-content" tabindex="-1">
    <div class="attendance-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.attendance.index') }}">Attendance</a><span>/</span><strong>Correction requests</strong></div>
    <section class="page-heading attendance-page-heading"><div><div class="eyebrow"><i></i> Attendance management</div><h1>Correction requests</h1><p>Review requested changes to attendance records before they affect reports.</p></div><div class="heading-actions"><button class="btn btn-quiet" type="button" data-attendance-toast="Correction export started"><svg class="icon icon-sm"><use href="#icon-download"/></svg> Export</button></div></section>
    <section class="attendance-mini-stat-row"><article><strong>{{ collect($correctionRequests)->where('tone', 'pending')->count() }}</strong><span>Pending review</span><i class="orange"></i></article><article><strong>{{ collect($correctionRequests)->where('tone', 'approved')->count() }}</strong><span>Approved</span><i class="green"></i></article><article><strong>{{ collect($correctionRequests)->where('tone', 'inactive')->count() }}</strong><span>Rejected</span><i class="red"></i></article><article><strong>{{ count($correctionRequests) }}</strong><span>Total requests</span><i class="blue"></i></article></section>
    <section class="module-card attendance-list-card attendance-extra-card"><div class="module-toolbar"><label class="listing-search" for="correction-search"><svg class="ui-icon"><use href="#icon-search"/></svg><input id="correction-search" type="search" placeholder="Search request, student or teacher" data-attendance-search><kbd>/</kbd></label><div class="module-toolbar__actions"><select class="module-select" data-attendance-filter="status"><option value="">All statuses</option><option value="pending review">Pending review</option><option value="approved">Approved</option><option value="rejected">Rejected</option></select><select class="module-select"><option>All dates</option><option>This week</option><option>This month</option></select></div></div><div class="module-meta"><strong><span data-attendance-visible-count>{{ count($correctionRequests) }}</span> requests</strong><span>Approval history is retained for audit.</span></div><div class="attendance-table-wrap"><table class="data-table attendance-extra-table" data-attendance-filter-table><thead><tr><th>Request</th><th>Student</th><th>Date</th><th>Requested change</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead><tbody>@forelse ($correctionRequests as $request)<tr data-attendance-screen-row data-search="{{ strtolower($request['number'].' '.$request['requester'].' '.$request['subject'].' '.$request['reason']) }}" data-status="{{ strtolower($request['status']) }}"><td><strong>{{ $request['number'] }}</strong><small>By {{ $request['requester'] }}</small></td><td>{{ $request['subject'] }}</td><td>{{ $request['date'] }}</td><td><span class="attendance-change-pill">{{ $request['change'] }}</span></td><td>{{ $request['reason'] }}</td><td><x-ui.badge :status="$request['tone']">{{ $request['status'] }}</x-ui.badge></td><td><div class="attendance-row-actions"><button class="attendance-row-button attendance-row-button--approve" type="button" data-attendance-action="correction" data-attendance-id="{{ $request['id'] }}" data-attendance-decision="approved">Approve</button><button class="attendance-row-button attendance-row-button--reject" type="button" data-attendance-action="correction" data-attendance-id="{{ $request['id'] }}" data-attendance-decision="rejected">Reject</button></div></td></tr>@empty<tr><td colspan="7">No correction requests found.</td></tr>@endforelse</tbody></table><div class="listing-empty" data-attendance-empty hidden><strong>No correction requests found</strong><span>Try another search or status filter.</span></div></div></section>
</div>
@break
@case('daily')
<div class="content school-admin-content attendance-content attendance-extra-content" id="main-content" tabindex="-1">
    <div class="attendance-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.attendance.index') }}">Attendance</a><span>/</span><strong>Daily attendance</strong></div>
    <section class="page-heading attendance-page-heading"><div><div class="eyebrow"><i></i> Attendance management</div><h1>Daily attendance</h1><p>Review attendance completion and class-level presence for the selected day.</p></div><div class="heading-actions"><button class="btn btn-quiet" type="button" data-attendance-toast="Daily report exported"><svg class="icon icon-sm"><use href="#icon-download"/></svg> Export report</button><a class="btn btn-primary" href="{{ route('school-admin.attendance.student') }}"><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Mark attendance</a></div></section>
    <section class="attendance-filter-card"><div class="attendance-field"><label for="daily-date">Attendance date</label><div class="attendance-input-wrap"><svg class="icon icon-sm"><use href="#icon-calendar"/></svg><input id="daily-date" type="date" value="{{ $attendanceDateInput }}"></div></div><div class="attendance-field"><label for="daily-branch">Branch</label><select id="daily-branch"><option>All branches</option>@foreach ($branchOptions as $branch)<option>{{ $branch }}</option>@endforeach</select></div><div class="attendance-field"><label for="daily-status">Status</label><select id="daily-status" data-attendance-filter="status"><option value="">All completion states</option><option value="complete">Complete</option><option value="pending">Pending</option></select></div><span class="attendance-filter-note"><i></i> {{ $attendanceDate }}</span></section>
    <section class="attendance-summary-grid attendance-summary-grid--daily"><article class="is-present"><span class="attendance-summary-icon"><svg class="icon"><use href="#icon-check"/></svg></span><div><strong>{{ $attendanceSummary['present'] }}</strong><small>Present Â· {{ $attendanceSummary['rate'] }}%</small></div></article><article class="is-absent"><span class="attendance-summary-icon"><svg class="icon"><use href="#icon-close"/></svg></span><div><strong>{{ $attendanceSummary['absent'] }}</strong><small>Absent students</small></div></article><article class="is-leave"><span class="attendance-summary-icon"><svg class="icon"><use href="#icon-clock"/></svg></span><div><strong>{{ $attendanceSummary['leave'] }}</strong><small>On recorded leave</small></div></article><article class="attendance-summary-total"><div><strong>{{ count($dailyClasses) }} classes recorded</strong><small>Based on attendance records for the selected day.</small></div><button type="button" data-attendance-toast="Reminder notifications sent"><svg class="icon icon-sm"><use href="#icon-bell"/></svg> Send reminders</button></article></section>
    <section class="module-card attendance-list-card attendance-extra-card"><div class="module-card__heading"><div><h2>Class attendance completion</h2><p>Class teachers can open their register to update or submit attendance.</p></div><span class="attendance-live"><i></i> {{ count($dailyClasses) }} classes recorded</span></div><div class="attendance-table-wrap"><table class="data-table attendance-extra-table"><thead><tr><th>Class and section</th><th>Class teacher</th><th>Students</th><th>Present</th><th>Attendance rate</th><th>Status</th><th>Action</th></tr></thead><tbody>@forelse ($dailyClasses as $class)<tr data-attendance-screen-row data-status="{{ $class['tone'] === 'warning' ? 'pending' : 'complete' }}"><td><strong>{{ $class['class'] }}</strong><small>Period register Â· {{ $attendanceDate }}</small></td><td>{{ $class['teacher'] }}</td><td>{{ $class['students'] }}</td><td><span class="attendance-breakdown"><b>{{ $class['present'] }}</b> present <em>Â· {{ $class['absent'] }} absent Â· {{ $class['leave'] }} leave</em></span></td><td><div class="attendance-rate"><span><i></i></span><b>{{ $class['rate'] }}</b></div></td><td><x-ui.badge :status="$class['tone']">{{ $class['tone'] === 'warning' ? 'Needs attention' : 'Submitted' }}</x-ui.badge></td><td><a class="attendance-row-link" href="{{ route('school-admin.attendance.student') }}">Open register <svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a></td></tr>@empty<tr><td colspan="7">No attendance records found for {{ $attendanceDate }}.</td></tr>@endforelse</tbody></table></div><div class="attendance-extra-footer"><span>Last updated {{ now()->format('d M Y H:i') }}</span><button class="attendance-copy-link" type="button" data-attendance-toast="Daily attendance refreshed">Refresh data</button></div></section>
</div>
@break
@case('leave-approvals')
<div class="content school-admin-content attendance-content attendance-extra-content" id="main-content" tabindex="-1">
    <div class="attendance-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.attendance.index') }}">Attendance</a><span>/</span><strong>Leave approvals</strong></div>
    <section class="page-heading attendance-page-heading"><div><div class="eyebrow"><i></i> Attendance management</div><h1>Leave approvals</h1><p>Review student and staff leave requests and keep attendance status accurate.</p></div><div class="heading-actions"><button class="btn btn-primary" type="button" data-open-leave-modal><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Create leave request</button></div></section>
    <section class="attendance-mini-stat-row"><article><strong>{{ collect($leaveApprovals)->where('tone', 'pending')->count() }}</strong><span>Pending approvals</span><i class="orange"></i></article><article><strong>{{ collect($leaveApprovals)->where('tone', 'approved')->count() }}</strong><span>Approved</span><i class="green"></i></article><article><strong>{{ collect($leaveApprovals)->where('tone', 'inactive')->count() }}</strong><span>Rejected</span><i class="red"></i></article><article><strong>{{ collect($leaveApprovals)->sum(fn ($request) => (int) ($request['days'] ?? 0)) }}</strong><span>Leave days</span><i class="blue"></i></article></section>
    <section class="module-card attendance-list-card attendance-extra-card"><div class="module-toolbar"><label class="listing-search" for="leave-search"><svg class="ui-icon"><use href="#icon-search"/></svg><input id="leave-search" type="search" placeholder="Search name, leave type or requester" data-attendance-search><kbd>/</kbd></label><div class="module-toolbar__actions"><select class="module-select" data-attendance-filter="status"><option value="">All statuses</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="rejected">Rejected</option></select><select class="module-select"><option>All request types</option><option>Student leave</option><option>Staff leave</option></select></div></div><div class="module-meta"><strong><span data-attendance-visible-count>{{ count($leaveApprovals) }}</span> leave requests</strong><span>Requests are routed to the assigned approver.</span></div><div class="attendance-table-wrap"><table class="data-table attendance-extra-table"><thead><tr><th>Applicant</th><th>Leave type</th><th>Dates</th><th>Duration</th><th>Requested by</th><th>Status</th><th>Actions</th></tr></thead><tbody>@forelse ($leaveApprovals as $request)<tr data-attendance-screen-row data-search="{{ strtolower($request['name'].' '.$request['role'].' '.$request['type'].' '.$request['requestedBy']) }}" data-status="{{ strtolower($request['status']) }}"><td><div class="attendance-student"><span class="school-avatar">{{ $request['initials'] }}</span><span><strong>{{ $request['name'] }}</strong><small>{{ $request['role'] }}</small></span></div></td><td>{{ $request['type'] }}</td><td>{{ $request['dates'] }}</td><td>{{ $request['days'] }}</td><td>{{ $request['requestedBy'] }}</td><td><x-ui.badge :status="$request['tone']">{{ $request['status'] }}</x-ui.badge></td><td>@if (strtolower($request['status']) === 'pending')<div class="attendance-row-actions"><button class="attendance-row-button attendance-row-button--approve" type="button" data-attendance-action="leave" data-attendance-id="{{ $request['id'] }}" data-attendance-decision="approved">Approve</button><button class="attendance-row-button attendance-row-button--reject" type="button" data-attendance-action="leave" data-attendance-id="{{ $request['id'] }}" data-attendance-decision="rejected">Reject</button></div>@else<span class="attendance-breakdown">Reviewed</span>@endif</td></tr>@empty<tr><td colspan="7">No leave requests found.</td></tr>@endforelse</tbody></table><div class="listing-empty" data-attendance-empty hidden><strong>No leave requests found</strong><span>Try another search or status filter.</span></div></div></section>
    <div class="timetable-modal" data-leave-modal hidden><div class="timetable-modal-backdrop" data-close-leave-modal></div><section class="timetable-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="leave-modal-title"><div class="timetable-modal-heading"><div><span>Attendance management</span><h2 id="leave-modal-title">Create leave request</h2><span>Requests remain pending until an authorised approver reviews them.</span></div><button type="button" data-close-leave-modal aria-label="Close">Ã—</button></div><form data-leave-form><label class="timetable-modal-field"><span>Applicant</span><select name="applicant" data-leave-applicant required><option value="">Choose a student or employee</option><optgroup label="Students">@foreach ($leaveStudents as $student)<option value="student:{{ $student->id }}">{{ $student->full_name }} Â· {{ $student->class_name }} {{ $student->section }}</option>@endforeach</optgroup><optgroup label="Employees">@foreach ($leaveEmployees as $employee)<option value="employee:{{ $employee->id }}">{{ $employee->name }} Â· {{ str($employee->role)->replace('_', ' ')->title() }}</option>@endforeach</optgroup></select></label><div class="attendance-toolbar-card"><label class="timetable-modal-field"><span>Starts on</span><input name="starts_on" type="date" required></label><label class="timetable-modal-field"><span>Ends on</span><input name="ends_on" type="date" required></label></div><label class="timetable-modal-field"><span>Leave type</span><select name="leave_type" required><option value="personal">Personal</option><option value="medical">Medical</option><option value="emergency">Emergency</option><option value="official">Official</option></select></label><label class="timetable-modal-field"><span>Reason</span><textarea name="reason" rows="4" maxlength="2000" required></textarea></label><div class="timetable-modal-actions"><button class="ui-button ui-button--quiet" type="button" data-close-leave-modal>Cancel</button><button class="ui-button ui-button--primary" type="submit">Submit request</button></div></form></section></div>
</div>
@break
@case('monthly')
<div class="content school-admin-content attendance-content attendance-extra-content" id="main-content" tabindex="-1">
    <div class="attendance-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.attendance.index') }}">Attendance</a><span>/</span><strong>Monthly attendance</strong></div>
    <section class="page-heading attendance-page-heading"><div><div class="eyebrow"><i></i> Attendance management</div><h1>Monthly attendance calendar</h1><p>Track attendance trends and identify days or classes that need follow-up.</p></div><div class="heading-actions"><button class="btn btn-quiet" type="button" data-attendance-toast="Monthly calendar exported"><svg class="icon icon-sm"><use href="#icon-download"/></svg> Export calendar</button></div></section>
    <section class="attendance-filter-card"><div class="attendance-field"><label for="monthly-month">Month</label><select id="monthly-month"><option>{{ now()->format('F Y') }}</option></select></div><div class="attendance-field"><label for="monthly-class">Class</label><select id="monthly-class"><option>All classes</option>@foreach ($classOptions as $class)<option>{{ $class }}</option>@endforeach</select></div><div class="attendance-field"><label for="monthly-view">View</label><select id="monthly-view"><option>Attendance rate</option><option>Present count</option><option>Absence count</option></select></div><div class="attendance-month-nav"><button type="button" data-attendance-toast="Previous month">â€¹</button><strong>{{ now()->format('F Y') }}</strong><button type="button" data-attendance-toast="Next month">â€º</button></div></section>
    <section class="attendance-summary-grid attendance-summary-grid--daily"><article class="is-present"><span class="attendance-summary-icon"><svg class="icon"><use href="#icon-chart"/></svg></span><div><strong>{{ $monthlySummary['average'] }}%</strong><small>Monthly average</small></div></article><article class="is-absent"><span class="attendance-summary-icon"><svg class="icon"><use href="#icon-clock"/></svg></span><div><strong>{{ $monthlySummary['below'] }}</strong><small>Days below 90%</small></div></article><article class="is-leave"><span class="attendance-summary-icon"><svg class="icon"><use href="#icon-calendar"/></svg></span><div><strong>{{ $monthlySummary['days'] }}</strong><small>Days with records</small></div></article><article class="attendance-summary-total"><div><strong>Class comparison</strong><small>{{ $monthlySummary['best'] }}</small></div><x-ui.badge status="information">Stored data</x-ui.badge></article></section>
    <section class="attendance-monthly-layout"><article class="module-card attendance-calendar-card"><div class="module-card__heading"><div><h2>{{ now()->format('F Y') }}</h2><p>Daily attendance rate across all branches.</p></div><div class="attendance-legend"><span><i class="good"></i> 90%+</span><span><i class="watch"></i> Below 90%</span><span><i class="weekend"></i> Weekend</span></div></div><div class="attendance-calendar-grid"><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>@forelse ($monthlyDays as $day)<button type="button" class="attendance-calendar-day is-{{ strtolower($day['tone']) }}" data-attendance-toast="{{ $day['day'] }} attendance details"><b>{{ $day['day'] }}</b><small>{{ $day['weekday'] }}</small><strong>{{ $day['rate'] }}</strong><em>{{ $day['status'] }}</em></button>@empty<div class="listing-empty"><strong>No monthly attendance records</strong><span>Attendance records will appear on the calendar.</span></div>@endforelse</div></article><article class="module-card attendance-trend-card"><div class="module-card__heading"><div><h2>Attendance trend</h2><p>Average daily rate</p></div><span class="attendance-trend-value">{{ $monthlySummary['average'] }}%</span></div><div class="attendance-trend-chart">@forelse ($monthlyDays as $day)<div><span title="{{ $day['rate'] }}"></span></div>@empty<div class="listing-empty"><strong>No trend data</strong><span>Trend data will appear after attendance is recorded.</span></div>@endforelse</div><div class="attendance-chart-labels">@foreach (array_slice($monthlyDays, 0, 4) as $day)<span>{{ $day['day'] }} {{ now()->format('M') }}</span>@endforeach</div><div class="attendance-trend-note"><i></i><span>Calculated from attendance records.</span></div></article></section>
</div>
@break
@case('notification-history')
<div class="content school-admin-content attendance-content attendance-extra-content" id="main-content" tabindex="-1">
    <div class="attendance-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.attendance.index') }}">Attendance</a><span>/</span><strong>Parent notification history</strong></div>
    <section class="page-heading attendance-page-heading"><div><div class="eyebrow"><i></i> Attendance management</div><h1>Parent notification history</h1><p>Trace attendance alerts and monthly updates sent to parents and guardians.</p></div><div class="heading-actions"><button class="btn btn-primary" type="button" data-attendance-toast="Notification composer opened"><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Send notification</button></div></section>
    <section class="attendance-mini-stat-row"><article><strong>{{ collect($notificationHistory)->where('tone', 'approved')->count() }}</strong><span>Delivered</span><i class="green"></i></article><article><strong>{{ count($notificationHistory) > 0 ? round((collect($notificationHistory)->where('tone', 'approved')->count() / count($notificationHistory)) * 100, 1) : 0 }}%</strong><span>Delivery rate</span><i class="blue"></i></article><article><strong>{{ collect($notificationHistory)->whereIn('tone', ['pending', 'inactive'])->count() }}</strong><span>Needs attention</span><i class="orange"></i></article><article><strong>{{ collect($notificationHistory)->pluck('channel')->filter()->unique()->count() }}</strong><span>Channels active</span><i class="purple"></i></article></section>
    <section class="module-card attendance-list-card attendance-extra-card"><div class="module-toolbar"><label class="listing-search" for="notification-search"><svg class="ui-icon"><use href="#icon-search"/></svg><input id="notification-search" type="search" placeholder="Search notification or recipient" data-attendance-search><kbd>/</kbd></label><div class="module-toolbar__actions"><select class="module-select" data-attendance-filter="status"><option value="">All delivery statuses</option><option value="delivered">Delivered</option><option value="pending">Pending</option><option value="failed">Failed</option></select><select class="module-select"><option>All channels</option></select></div></div><div class="module-meta"><strong><span data-attendance-visible-count>{{ count($notificationHistory) }}</span> notification records</strong><span>Retention is controlled by school policy.</span></div><div class="attendance-table-wrap"><table class="data-table attendance-extra-table" data-attendance-filter-table><thead><tr><th>Notification</th><th>Recipient</th><th>Channel</th><th>Sent at</th><th>Delivery</th><th>Status</th><th></th></tr></thead><tbody>@forelse ($notificationHistory as $notification)<tr data-attendance-screen-row data-search="{{ strtolower($notification['title'].' '.$notification['recipient'].' '.$notification['channel'].' '.$notification['delivered']) }}" data-status="{{ strtolower($notification['status']) }}"><td><strong>{{ $notification['title'] }}</strong></td><td>{{ $notification['recipient'] }}</td><td><span class="attendance-channel-pill">{{ $notification['channel'] }}</span></td><td>{{ $notification['sent'] }}</td><td>{{ $notification['delivered'] }}</td><td><x-ui.badge :status="$notification['tone']">{{ $notification['status'] }}</x-ui.badge></td><td><button class="attendance-row-button" type="button" data-attendance-toast="Notification details opened">View</button></td></tr>@empty<tr><td colspan="7">No notification records found.</td></tr>@endforelse</tbody></table><div class="listing-empty" data-attendance-empty hidden><strong>No notifications found</strong><span>Try another search or delivery status.</span></div></div></section>
</div>
@break
@case('reports')
<div class="content school-admin-content attendance-content attendance-extra-content" id="main-content" tabindex="-1">
    <div class="attendance-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.attendance.index') }}">Attendance</a><span>/</span><strong>Attendance reports</strong></div>
    <section class="page-heading attendance-page-heading"><div><div class="eyebrow"><i></i> Attendance management</div><h1>Attendance reports</h1><p>Monitor attendance health, follow up at-risk students and export school-wide insights.</p></div><div class="heading-actions"><button class="btn btn-quiet" type="button" data-attendance-toast="Report scheduled"><svg class="icon icon-sm"><use href="#icon-clock"/></svg> Schedule report</button><button class="btn btn-primary" type="button" data-attendance-toast="Report exported"><svg class="icon icon-sm"><use href="#icon-download"/></svg> Export report</button></div></section>
    <section class="attendance-filter-card"><div class="attendance-field"><label for="report-year">Academic year</label><select id="report-year">@forelse ($academicYearOptions as $year)<option>{{ $year }}</option>@empty<option>No academic year configured</option>@endforelse</select></div><div class="attendance-field"><label for="report-period">Reporting period</label><select id="report-period"><option>{{ now()->format('F Y') }}</option><option>Year to date</option></select></div><div class="attendance-field"><label for="report-branch">Branch</label><select id="report-branch"><option>All branches</option>@foreach ($branchOptions as $branch)<option>{{ $branch }}</option>@endforeach</select></div><span class="attendance-filter-note"><i></i> Based on stored attendance data</span></section>
    <section class="attendance-report-grid">@foreach ($reportRows as $report)<article class="attendance-report-card"><div class="attendance-report-card__top"><span class="attendance-report-icon {{ $report['tone'] }}"><svg class="icon"><use href="#icon-chart"/></svg></span><span class="attendance-report-change {{ $report['tone'] }}">{{ $report['change'] }}</span></div><strong>{{ $report['value'] }}</strong><h2>{{ $report['label'] }}</h2><small>{{ $report['copy'] }}</small></article>@endforeach</section>
    <section class="attendance-report-layout"><article class="module-card attendance-report-chart-card"><div class="module-card__heading"><div><h2>Attendance trend</h2><p>Monthly average across all students.</p></div><span class="attendance-trend-value">{{ $monthlySummary['average'] }}%</span></div><div class="attendance-report-bars">@forelse ($reportTrend as $day)<div><span></span><small>{{ $day['day'] }} {{ now()->format('M') }}</small></div>@empty<div class="listing-empty"><strong>No trend data</strong><span>Trend data will appear after attendance is recorded.</span></div>@endforelse</div><div class="attendance-report-chart-foot"><span>Target <b>Not configured</b></span><span>Current <b>{{ $monthlySummary['average'] }}%</b></span></div></article><article class="module-card attendance-report-action-card"><div class="module-card__heading"><div><h2>Recommended actions</h2><p>Priorities based on this report.</p></div><span class="attendance-action-count">{{ collect($actionCounts)->sum() }}</span></div>@if ($actionCounts['corrections'] > 0)<a href="{{ route('school-admin.attendance.screen', ['screen' => 'corrections']) }}"><span class="quick-action-icon orange">!</span><span><strong>Review attendance corrections</strong><small>{{ $actionCounts['corrections'] }} requests need verification</small></span><svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a>@endif @if ($actionCounts['notifications'] > 0)<a href="{{ route('school-admin.attendance.screen', ['screen' => 'notification-history']) }}"><span class="quick-action-icon blue"><svg class="icon"><use href="#icon-bell"/></svg></span><span><strong>Check parent notifications</strong><small>{{ $actionCounts['notifications'] }} messages need attention</small></span><svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a>@endif @if ($actionCounts['leave'] > 0)<a href="{{ route('school-admin.attendance.screen', ['screen' => 'leave-approvals']) }}"><span class="quick-action-icon purple"><svg class="icon"><use href="#icon-clock"/></svg></span><span><strong>Approve pending leave</strong><small>{{ $actionCounts['leave'] }} requests need action</small></span><svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a>@endif @if (collect($actionCounts)->sum() === 0)<div class="listing-empty"><strong>No recommended actions</strong><span>Action items will appear when records need review.</span></div>@endif</article></section>
</div>
@break
@case('staff')
<div class="content school-admin-content attendance-content attendance-extra-content" id="main-content" tabindex="-1">
    <div class="attendance-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.attendance.index') }}">Attendance</a><span>/</span><strong>Staff attendance</strong></div>
    <section class="page-heading attendance-page-heading"><div><div class="eyebrow"><i></i> Attendance management</div><h1>Staff attendance</h1><p>Record employee attendance in one batch and keep late arrivals and leave status auditable.</p></div><div class="heading-actions"><button class="btn btn-quiet" type="button" data-attendance-toast="Staff report export is available from the reports screen"><svg class="icon icon-sm"><use href="#icon-download"/></svg> Export report</button><button class="btn btn-primary" type="button" data-mark-all-staff-present><svg class="icon icon-sm"><use href="#icon-check"/></svg> Mark all present</button></div></section>
    <section class="attendance-filter-card"><div class="attendance-field"><label for="staff-date">Attendance date</label><div class="attendance-input-wrap"><svg class="icon icon-sm"><use href="#icon-calendar"/></svg><input id="staff-date" type="date" value="{{ $attendanceDateInput }}"></div></div><div class="attendance-field"><label for="staff-department">Department</label><select id="staff-department"><option>All departments</option></select></div><label class="listing-search attendance-staff-search" for="staff-search"><svg class="ui-icon"><use href="#icon-search"/></svg><input id="staff-search" type="search" placeholder="Search staff name or role" data-attendance-search><kbd>/</kbd></label></section>
    <section class="attendance-summary-grid attendance-summary-grid--daily"><article class="is-present"><span class="attendance-summary-icon"><svg class="icon"><use href="#icon-check"/></svg></span><div><strong>{{ $staffAttendanceSummary['present'] }}</strong><small>Present Â· {{ $staffAttendanceSummary['rate'] }}%</small></div></article><article class="is-absent"><span class="attendance-summary-icon"><svg class="icon"><use href="#icon-close"/></svg></span><div><strong>{{ $staffAttendanceSummary['absent'] }}</strong><small>Absent</small></div></article><article class="is-leave"><span class="attendance-summary-icon"><svg class="icon"><use href="#icon-clock"/></svg></span><div><strong>{{ $staffAttendanceSummary['leave'] }}</strong><small>On leave</small></div></article><article class="attendance-summary-total"><div><strong>{{ $staffAttendanceSummary['total'] }} staff records</strong><small>Employee attendance for {{ $attendanceDate }}.</small></div><x-ui.badge status="information">Stored data</x-ui.badge></article></section>
    <section class="module-card attendance-list-card attendance-extra-card"><div class="module-card__heading"><div><h2>Staff register</h2><p>{{ count($staffAttendance) }} staff members Â· {{ $attendanceDate }}</p></div><span class="attendance-required"><i></i> Required before submission</span></div><div class="attendance-table-wrap"><table class="data-table attendance-extra-table" data-attendance-search-table><thead><tr><th>Staff member</th><th>Department</th><th>Check-in</th><th>Check-out</th><th>Status</th><th>Remarks</th></tr></thead><tbody>@forelse ($staffAttendance as $staff)<tr data-attendance-screen-row data-staff-row data-employee-id="{{ $staff['id'] }}" data-status="{{ $staff['status'] }}" data-search="{{ strtolower($staff['name'].' '.$staff['role'].' '.$staff['department'].' '.$staff['status']) }}"><td><div class="attendance-student"><span class="school-avatar">{{ $staff['initials'] }}</span><span><strong>{{ $staff['name'] }}</strong><small>{{ $staff['role'] }}</small></span></div></td><td>{{ $staff['department'] }}</td><td><input class="attendance-remark" type="time" value="{{ $staff['checkIn'] }}" data-staff-arrival aria-label="Check-in time for {{ $staff['name'] }}"></td><td><input class="attendance-remark" type="time" value="{{ $staff['checkOut'] }}" data-staff-departure aria-label="Check-out time for {{ $staff['name'] }}"></td><td><div class="attendance-status-control" role="group" aria-label="Attendance status for {{ $staff['name'] }}">@foreach (['Present' => 'P', 'Late' => 'T', 'Absent' => 'A', 'Leave' => 'L'] as $status => $letter)<button type="button" class="attendance-status-button {{ $staff['status'] === ($status === 'Leave' ? 'On leave' : $status) ? 'is-active is-'.$status : '' }}" data-staff-status="{{ $status }}" aria-label="{{ $status }} for {{ $staff['name'] }}" aria-pressed="{{ $staff['status'] === ($status === 'Leave' ? 'On leave' : $status) ? 'true' : 'false' }}"><b>{{ $letter }}</b><span>{{ $status }}</span></button>@endforeach</div></td><td><input class="attendance-remark" type="text" value="{{ $staff['remarks'] }}" placeholder="Add a remark" data-staff-remark aria-label="Remark for {{ $staff['name'] }}"></td></tr>@empty<tr><td colspan="6">No active staff members found.</td></tr>@endforelse</tbody></table></div><div class="attendance-list-footer"><span><svg class="icon icon-sm"><use href="#icon-check"/></svg> Attendance will be saved against {{ $attendanceDate }}.</span><button class="ui-button ui-button--primary" type="button" data-save-staff-attendance>Save staff attendance</button></div></section>
</div>
@break
@case('student')
<div class="content school-admin-content attendance-content" id="main-content" tabindex="-1">
    <div class="attendance-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.attendance.index') }}">Attendance</a><span>/</span><strong>Student attendance</strong></div>
    <section class="page-heading attendance-page-heading"><div><div class="eyebrow"><i></i> Attendance management</div><h1>Mark Student Attendance</h1><p>{{ $className }} â€“ Section {{ $section }}</p></div><div class="heading-actions"><button class="btn btn-quiet" type="button" data-attendance-toast="Attendance history opened"><svg class="icon icon-sm"><use href="#icon-clock"/></svg> Attendance history</button><button class="btn btn-primary" type="button" data-copy-summary><svg class="icon icon-sm"><use href="#icon-report"/></svg> Copy attendance summary</button></div></section>

    <section class="attendance-toolbar-card"><div class="attendance-field"><label for="attendance-date">Attendance date</label><div class="attendance-input-wrap"><svg class="icon icon-sm"><use href="#icon-calendar"/></svg><input id="attendance-date" type="date" value="{{ $attendanceDateInput }}" data-attendance-date></div></div><div class="attendance-field"><label for="attendance-branch">Branch</label><select id="attendance-branch" data-attendance-context><option value="">All branches</option>@foreach ($branchRecords as $branch)<option value="{{ $branch->id }}" @selected($branch->id === $selectedBranchId)>{{ $branch->name }}</option>@endforeach</select></div><div class="attendance-field"><label for="attendance-class">Class</label><select id="attendance-class" data-attendance-context><option value="">Choose class</option>@foreach ($classOptions as $option)<option {{ $option === $className ? 'selected' : '' }}>{{ $option }}</option>@endforeach</select></div><div class="attendance-field"><label for="attendance-section">Section</label><select id="attendance-section" data-attendance-context><option value="">Choose section</option>@foreach ($sectionOptions as $option)<option {{ $option === $section ? 'selected' : '' }}>{{ $option }}</option>@endforeach</select></div><div class="attendance-field"><label for="attendance-period">Period</label><select id="attendance-period" data-attendance-period>@foreach ($periodOptions as $option)<option value="{{ $option['value'] }}" @selected($option['value'] === $period)>{{ $option['label'] }}</option>@endforeach</select></div><div class="attendance-field"><label for="attendance-subject">Subject</label><select id="attendance-subject" data-attendance-subject><option value="">All subjects</option>@foreach ($subjectOptions as $subject)<option value="{{ $subject->id }}" @selected($subject->id === $selectedSubjectId)>{{ $subject->name }}</option>@endforeach</select></div><div class="attendance-toolbar-status"><x-ui.badge :status="$workflow['tone']"><span data-workflow-status>{{ $workflow['status'] }}</span></x-ui.badge><small data-last-saved>{{ $workflow['lastSaved'] }}</small></div></section>

    <section class="attendance-summary-grid" aria-label="Attendance summary"><article class="is-present"><span class="attendance-summary-icon"><svg class="icon"><use href="#icon-check"/></svg></span><div><strong data-summary-count="Present">{{ $attendanceSummary['present'] }}</strong><small>Present</small></div></article><article class="is-absent"><span class="attendance-summary-icon"><svg class="icon"><use href="#icon-close"/></svg></span><div><strong data-summary-count="Absent">{{ $attendanceSummary['absent'] }}</strong><small>Absent</small></div></article><article class="is-leave"><span class="attendance-summary-icon"><svg class="icon"><use href="#icon-clock"/></svg></span><div><strong data-summary-count="Leave">{{ $attendanceSummary['leave'] }}</strong><small>Leave</small></div></article><article class="attendance-summary-total"><div><strong>Total students: <span data-total-count="{{ $attendanceSummary['total'] }}">{{ $attendanceSummary['total'] }}</span></strong><small>{{ $className }} Â· Section {{ $section }}</small></div><button type="button" data-mark-all-present><svg class="icon icon-sm"><use href="#icon-check"/></svg> Mark all present</button></article></section>

    <section class="attendance-workspace"><article class="module-card attendance-list-card"><div class="attendance-list-heading"><div><h2>Student attendance</h2><p>Choose Present, Late, Absent or Leave for each student.</p></div><span class="attendance-required"><i></i> Required before submission</span></div><div class="attendance-table-wrap"><table class="data-table attendance-table"><thead><tr><th>Student</th><th>Roll no.</th><th>Attendance status</th><th>Remarks</th></tr></thead><tbody>@foreach ($students as $student)<tr data-attendance-row data-student-id="{{ $student['id'] }}" data-branch-id="{{ $student['branch_id'] }}" data-class-name="{{ $student['class_name'] }}" data-section="{{ $student['section'] }}" data-status="{{ $student['status'] }}"><td><div class="attendance-student"><span class="school-avatar">{{ $student['initials'] }}</span><span><strong>{{ $student['name'] }}</strong><small>{{ $className }} Â· Section {{ $section }}</small></span></div></td><td><span class="attendance-roll">{{ $student['roll'] }}</span></td><td><div class="attendance-status-control" role="group" aria-label="Attendance status for {{ $student['name'] }}">@foreach (['Present' => 'P', 'Late' => 'T', 'Absent' => 'A', 'Leave' => 'L'] as $status => $letter)<button type="button" class="attendance-status-button {{ $student['status'] === $status ? 'is-active is-'.$status : '' }}" data-attendance-status="{{ $status }}" aria-label="{{ $status }} for {{ $student['name'] }}" aria-pressed="{{ $student['status'] === $status ? 'true' : 'false' }}"><b>{{ $letter }}</b><span>{{ $status }}</span></button>@endforeach</div></td><td><input class="attendance-remark" type="text" value="{{ $student['remarks'] }}" placeholder="Add a remark" data-attendance-remark aria-label="Remark for {{ $student['name'] }}"></td></tr>@endforeach</tbody></table></div><div class="attendance-list-footer"><span><svg class="icon icon-sm"><use href="#icon-check"/></svg> Attendance will be saved against {{ $attendanceDate }}.</span><button class="attendance-copy-link" type="button" data-copy-summary>Copy summary</button></div></article>

        <aside class="attendance-side-column"><article class="module-card attendance-remarks-card"><div class="module-card__heading"><div><h2>Attendance remarks</h2><p>Add context for this class session.</p></div><span class="attendance-optional">Optional</span></div><textarea data-attendance-global-remark placeholder="Example: Period started 10 minutes late due to assembly."></textarea><div class="attendance-remark-hint"><svg class="icon icon-sm"><use href="#icon-report"/></svg><span>Remarks are visible to the approving principal.</span></div></article><article class="module-card attendance-notification-preview"><div class="module-card__heading"><div><h2>Parent notification preview</h2><p>Absence alerts for verified guardians.</p></div><span class="attendance-optional">Preview</span></div><div class="attendance-notification-preview__body" data-parent-notification-preview><p data-parent-notification-empty>No absence notifications to preview.</p><ul data-parent-notification-list hidden></ul></div><div class="attendance-remark-hint"><svg class="icon icon-sm"><use href="#icon-bell"/></svg><span>Alerts are queued only after submission.</span></div></article><article class="module-card attendance-approval-card"><div class="module-card__heading"><div><h2>Submission &amp; approval</h2><p>Complete the workflow before records are finalised.</p></div><x-ui.badge status="pending"><span data-approval-badge>{{ $workflow['status'] }}</span></x-ui.badge></div><div class="attendance-workflow"><div class="is-current" data-workflow-step="draft"><span>1</span><div><strong>Draft</strong><small>Save your changes</small></div></div><i></i><div data-workflow-step="submitted"><span>2</span><div><strong>Submitted</strong><small>Send for approval</small></div></div><i></i><div data-workflow-step="approved"><span>3</span><div><strong>Approved</strong><small>Principal review</small></div></div></div><div class="attendance-reviewer"><span class="school-avatar">PR</span><div><strong>{{ $workflow['reviewer'] }}</strong><small>Will receive this attendance record</small></div></div><div class="attendance-approval-actions"><button class="ui-button ui-button--quiet" type="button" data-save-attendance>Save draft</button><button class="ui-button ui-button--primary" type="button" data-submit-attendance>Submit for approval</button><button class="ui-button ui-button--outline" type="button" data-approve-attendance hidden>Approve attendance</button></div></article></aside>
    </section>
</div>
@break
@endswitch
<script>
    (() => {
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);
        const rows = [...document.querySelectorAll('[data-attendance-row]')];
        const workflowStatus = document.querySelector('[data-workflow-status]');
        const approvalBadge = document.querySelector('[data-approval-badge]');
        const lastSaved = document.querySelector('[data-last-saved]');
        const saveButton = document.querySelector('[data-save-attendance]');
        const submitButton = document.querySelector('[data-submit-attendance]');
        const approveButton = document.querySelector('[data-approve-attendance]');
        const notificationPreview = document.querySelector('[data-parent-notification-preview]');
        const notificationEmpty = notificationPreview?.querySelector('[data-parent-notification-empty]');
        const notificationList = notificationPreview?.querySelector('[data-parent-notification-list]');
        let attendanceSessionId = null;

        const attendanceRequest = async (path, method = 'POST', payload = null) => {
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
            const result = await window.EdunexaUI.readApiResponse(response, 'Attendance could not be saved.');
            return result.data;
        };

        const saveAttendance = async () => {
            const className = document.querySelector('#attendance-class')?.value;
            const section = document.querySelector('#attendance-section')?.value || '';
            const visibleRows = rows.filter((row) => !row.hidden && (!className || row.dataset.className === className) && (!section || row.dataset.section === section));
            if (!className || className === 'No class selected') throw new Error('Choose a class before saving attendance.');
            const classSections = new Set(rows.filter((row) => row.dataset.className === className).map((row) => row.dataset.section));
            if (classSections.size > 1 && !section) throw new Error('Choose a section before saving attendance.');
            if (!visibleRows.length) throw new Error('There are no students in the selected class and section.');

            const statusMap = { Present: 'PRESENT', Late: 'LATE', Absent: 'ABSENT', Leave: 'ON_LEAVE', 'Not marked': 'NOT_MARKED' };
            const period = document.querySelector('[data-attendance-period]')?.value || 'full-day';
            const result = await attendanceRequest('/api/v1/attendance/students/bulk', 'POST', {
                date: document.querySelector('[data-attendance-date]')?.value,
                branch_id: Number(document.querySelector('#attendance-branch')?.value) || null,
                class_name: className,
                section,
                period: period.toLowerCase().replaceAll(' ', '-'),
                subject_id: Number(document.querySelector('[data-attendance-subject]')?.value) || null,
                records: visibleRows.map((row) => ({
                    student_id: Number(row.dataset.studentId),
                    status: statusMap[row.dataset.status] || 'NOT_MARKED',
                    remarks: row.querySelector('[data-attendance-remark]')?.value || document.querySelector('[data-attendance-global-remark]')?.value || null,
                })),
            });
            attendanceSessionId = result.session.id;
            return result;
        };

        const updateSummary = () => {
            const visibleRows = rows.filter((row) => !row.hidden);
            ['Present', 'Absent', 'Leave'].forEach((status) => {
                const count = visibleRows.filter((row) => row.dataset.status === status).length;
                const node = document.querySelector(`[data-summary-count="${status}"]`);
                if (node) node.textContent = count;
            });
        };
        const updateNotificationPreview = () => {
            if (!notificationPreview || !notificationEmpty || !notificationList) return;
            const absentStudents = rows
                .filter((row) => row.dataset.status === 'Absent' && !row.hidden)
                .map((row) => row.querySelector('.attendance-student strong')?.textContent?.trim())
                .filter(Boolean);
            notificationList.replaceChildren(...absentStudents.map((name) => {
                const item = document.createElement('li');
                item.textContent = `${name} has been marked absent today.`;
                return item;
            }));
            notificationEmpty.hidden = absentStudents.length > 0;
            notificationList.hidden = absentStudents.length === 0;
        };
        const setStatus = (row, status) => {
            row.dataset.status = status;
            row.querySelectorAll('[data-attendance-status]').forEach((button) => {
                const active = button.dataset.attendanceStatus === status;
                button.classList.toggle('is-active', active);
                button.classList.toggle(`is-${button.dataset.attendanceStatus}`, active);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            updateSummary();
            updateNotificationPreview();
        };
        rows.forEach((row) => row.querySelectorAll('[data-attendance-status]').forEach((button) => button.addEventListener('click', () => setStatus(row, button.dataset.attendanceStatus))));
        document.querySelector('[data-mark-all-present]')?.addEventListener('click', () => { rows.filter((row) => !row.hidden).forEach((row) => setStatus(row, 'Present')); toast('All students marked present'); });

        const setWorkflow = (status) => {
            if (workflowStatus) workflowStatus.textContent = status;
            if (approvalBadge) approvalBadge.textContent = status;
            document.querySelectorAll('[data-workflow-step]').forEach((step) => {
                const order = { Draft: 1, Submitted: 2, Approved: 3 };
                const stepOrder = { draft: 1, submitted: 2, approved: 3 }[step.dataset.workflowStep];
                step.classList.toggle('is-complete', stepOrder < order[status]);
                step.classList.toggle('is-current', stepOrder === order[status]);
            });
            if (status === 'Submitted') { if (submitButton) submitButton.hidden = true; if (approveButton) approveButton.hidden = false; }
            if (status === 'Approved') { if (approveButton) approveButton.hidden = true; }
            if (lastSaved) lastSaved.textContent = 'Saved just now';
        };
        saveButton?.addEventListener('click', async () => {
            saveButton.disabled = true;
            try {
                await saveAttendance();
                setWorkflow('Draft');
                toast('Attendance draft saved.', 'success');
            } catch (error) {
                toast(error.message, 'error');
            } finally {
                saveButton.disabled = false;
            }
        });
        submitButton?.addEventListener('click', async () => {
            submitButton.disabled = true;
            try {
                await saveAttendance();
                await attendanceRequest(`/api/v1/attendance/sessions/${attendanceSessionId}/submit`);
                setWorkflow('Submitted');
                toast('Attendance submitted for approval.', 'success');
            } catch (error) {
                toast(error.message, 'error');
            } finally {
                submitButton.disabled = false;
            }
        });
        approveButton?.addEventListener('click', async () => {
            if (!attendanceSessionId) {
                toast('Save this attendance session before approving it.');
                return;
            }
            approveButton.disabled = true;
            try {
                await attendanceRequest(`/api/v1/attendance/sessions/${attendanceSessionId}/approve`);
                setWorkflow('Approved');
                toast('Attendance approved.', 'success');
            } catch (error) {
                toast(error.message, 'error');
            } finally {
                approveButton.disabled = false;
            }
        });

        const classSelect = document.querySelector('#attendance-class');
        const sectionSelect = document.querySelector('#attendance-section');
        const filterAttendanceStudents = () => {
            const selectedClass = classSelect?.value;
            const selectedSection = sectionSelect?.value;
            const selectedBranch = document.querySelector('#attendance-branch')?.value;
            rows.forEach((row) => {
                row.hidden = Boolean(selectedClass && row.dataset.className !== selectedClass)
                    || Boolean(selectedSection && row.dataset.section !== selectedSection)
                    || Boolean(selectedBranch && row.dataset.branchId !== selectedBranch);
            });
        };
        classSelect?.addEventListener('change', filterAttendanceStudents);
        sectionSelect?.addEventListener('change', filterAttendanceStudents);
        if (classSelect && !classSelect.value) {
            const firstStudent = rows.find((row) => row.dataset.className);
            if (firstStudent) classSelect.value = firstStudent.dataset.className;
        }
        if (sectionSelect && !sectionSelect.value) {
            const firstSection = rows.find((row) => row.dataset.className === classSelect?.value)?.dataset.section;
            if (firstSection) sectionSelect.value = firstSection;
        }
        filterAttendanceStudents();
        updateNotificationPreview();
        const loadAttendanceSession = async () => {
            if (!classSelect?.value || !document.querySelector('[data-attendance-date]')?.value) return;
            const parameters = new URLSearchParams({
                date: document.querySelector('[data-attendance-date]').value,
                class_name: classSelect.value,
                section: sectionSelect?.value || '',
                period: (document.querySelector('[data-attendance-period]')?.value || 'full-day').toLowerCase().replaceAll(' ', '-'),
                subject_id: document.querySelector('[data-attendance-subject]')?.value || '',
                branch_id: document.querySelector('#attendance-branch')?.value || '',
            });
            try {
                const response = await attendanceRequest(`/api/v1/attendance/students?${parameters}`, 'GET');
                const records = Array.isArray(response) ? response : (response?.data ?? []);
                records.forEach((record) => {
                    const row = rows.find((item) => Number(item.dataset.studentId) === Number(record.student_id));
                    const label = { PRESENT: 'Present', ABSENT: 'Absent', LATE: 'Late', ON_LEAVE: 'Leave', HALF_DAY: 'Present', NOT_MARKED: 'Not marked' }[record.status];
                    if (row && label) setStatus(row, label);
                    if (row && record.remarks) row.querySelector('[data-attendance-remark]').value = record.remarks;
                    if (record.session?.id) attendanceSessionId = record.session.id;
                });
                const status = records[0]?.session?.workflow_status;
                if (status === 'submitted') setWorkflow('Submitted');
                if (status === 'approved') setWorkflow('Approved');
            } catch {
                // The grid remains usable if a viewer cannot access saved attendance history.
            }
        };
        const contextControls = [
            document.querySelector('[data-attendance-date]'),
            classSelect,
            sectionSelect,
            document.querySelector('[data-attendance-period]'),
            document.querySelector('[data-attendance-subject]'),
            document.querySelector('#attendance-branch'),
        ].filter(Boolean);
        contextControls.forEach((control) => control.addEventListener('change', () => {
            const query = new URLSearchParams({
                date: document.querySelector('[data-attendance-date]')?.value || '',
                class_name: classSelect?.value || '',
                section: sectionSelect?.value || '',
                period: document.querySelector('[data-attendance-period]')?.value || 'full-day',
                subject_id: document.querySelector('[data-attendance-subject]')?.value || '',
                branch_id: document.querySelector('#attendance-branch')?.value || '',
            });
            window.location.assign(`${window.location.pathname}?${query}`);
        }));
        loadAttendanceSession();

        document.querySelectorAll('[data-attendance-action]').forEach((button) => button.addEventListener('click', async () => {
            const action = button.dataset.attendanceAction;
            const id = button.dataset.attendanceId;
            const decision = button.dataset.attendanceDecision;
            if (!action || !id || !decision) return;
            button.disabled = true;
            try {
                const endpoint = action === 'correction'
                    ? `/api/v1/attendance/corrections/${id}/approve`
                    : `/api/v1/attendance/leaves/${id}/review`;
                await attendanceRequest(endpoint, 'POST', { decision });
                toast(`${action === 'correction' ? 'Correction' : 'Leave request'} ${decision}.`);
                window.setTimeout(() => window.location.reload(), 500);
            } catch (error) {
                toast(error.message, 'error');
                button.disabled = false;
            }
        }));

        document.querySelectorAll('[data-attendance-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.attendanceToast)));

        const search = document.querySelector('[data-attendance-search]');
        const filters = [...document.querySelectorAll('[data-attendance-filter]')];
        const screenRows = [...document.querySelectorAll('[data-attendance-screen-row]')];
        const visibleCount = document.querySelector('[data-attendance-visible-count]');
        const empty = document.querySelector('[data-attendance-empty]');
        const applyScreenFilters = () => {
            if (!screenRows.length) return;
            const query = (search?.value || '').trim().toLowerCase();
            let visible = 0;
            screenRows.forEach((row) => {
                const matchesSearch = !query || (row.dataset.search || '').includes(query);
                const matchesFilters = filters.every((filter) => !filter.value || row.dataset[filter.dataset.attendanceFilter] === filter.value.toLowerCase());
                const show = matchesSearch && matchesFilters;
                row.hidden = !show;
                if (show) visible += 1;
            });
            if (visibleCount) visibleCount.textContent = visible;
            if (empty) empty.hidden = visible !== 0;
        };
        search?.addEventListener('input', applyScreenFilters);
        filters.forEach((filter) => filter.addEventListener('change', applyScreenFilters));

        document.querySelector('#daily-date')?.addEventListener('change', (event) => {
            const url = new URL(window.location.href);
            url.searchParams.set('date', event.target.value);
            window.location.assign(url.toString());
        });

        document.querySelectorAll('[data-copy-summary]').forEach((button) => button.addEventListener('click', async () => {
            const summary = `${document.querySelector('[data-total-count]')?.textContent || 0} students Â· ${['Present', 'Absent', 'Leave'].map((status) => `${document.querySelector(`[data-summary-count="${status}"]`)?.textContent || 0} ${status.toLowerCase()}`).join(' Â· ')}`;
            try { await navigator.clipboard.writeText(summary); } catch (error) { /* Clipboard access is optional. */ }
            toast('Attendance summary copied');
        }));

        const staffRows = [...document.querySelectorAll('[data-staff-row]')];
        const staffStatusMap = { Present: 'PRESENT', Late: 'LATE', Absent: 'ABSENT', Leave: 'ON_LEAVE' };
        const setStaffStatus = (row, status) => {
            row.dataset.status = status;
            row.querySelectorAll('[data-staff-status]').forEach((button) => {
                const active = button.dataset.staffStatus === status;
                button.classList.toggle('is-active', active);
                button.classList.toggle(`is-${button.dataset.staffStatus}`, active);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        };
        staffRows.forEach((row) => row.querySelectorAll('[data-staff-status]').forEach((button) => button.addEventListener('click', () => setStaffStatus(row, button.dataset.staffStatus))));
        document.querySelector('[data-mark-all-staff-present]')?.addEventListener('click', () => {
            staffRows.forEach((row) => setStaffStatus(row, 'Present'));
            toast('All staff members marked present');
        });
        document.querySelector('[data-save-staff-attendance]')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            if (!staffRows.length) { toast('No active staff members are available.'); return; }
            button.disabled = true;
            try {
                await attendanceRequest('/api/v1/attendance/employees/bulk', 'POST', {
                    date: document.querySelector('#staff-date')?.value,
                    records: staffRows.map((row) => ({
                        employee_id: Number(row.dataset.employeeId),
                        status: staffStatusMap[row.dataset.status] || 'NOT_MARKED',
                        arrival_time: row.querySelector('[data-staff-arrival]')?.value || null,
                        departure_time: row.querySelector('[data-staff-departure]')?.value || null,
                        remarks: row.querySelector('[data-staff-remark]')?.value || null,
                    })),
                });
                toast('Staff attendance saved.', 'success');
                window.setTimeout(() => window.location.reload(), 500);
            } catch (error) {
                toast(error.message, 'error');
            } finally {
                button.disabled = false;
            }
        });
        document.querySelector('#staff-date')?.addEventListener('change', (event) => {
            const url = new URL(window.location.href);
            url.searchParams.set('date', event.target.value);
            window.location.assign(url.toString());
        });

        const leaveModal = document.querySelector('[data-leave-modal]');
        const leaveForm = document.querySelector('[data-leave-form]');
        const closeLeaveModal = () => leaveModal?.setAttribute('hidden', 'hidden');
        document.querySelector('[data-open-leave-modal]')?.addEventListener('click', () => leaveModal?.removeAttribute('hidden'));
        document.querySelectorAll('[data-close-leave-modal]').forEach((button) => button.addEventListener('click', closeLeaveModal));
        leaveForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const applicant = form.elements.applicant.value.split(':');
            const submit = form.querySelector('[type="submit"]');
            if (applicant.length !== 2 || !applicant[1]) { toast('Choose an applicant.'); return; }
            if (form.elements.ends_on.value < form.elements.starts_on.value) { toast('The end date must be on or after the start date.'); return; }
            submit.disabled = true;
            try {
                await attendanceRequest('/api/v1/attendance/leaves', 'POST', {
                    [`${applicant[0]}_id`]: Number(applicant[1]),
                    starts_on: form.elements.starts_on.value,
                    ends_on: form.elements.ends_on.value,
                    leave_type: form.elements.leave_type.value,
                    reason: form.elements.reason.value,
                });
                toast('Leave request submitted for approval.', 'success');
                window.setTimeout(() => window.location.reload(), 500);
            } catch (error) {
                toast(error.message, 'error');
                submit.disabled = false;
            }
        });
    })();
</script>
@endsection
