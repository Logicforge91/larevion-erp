<main class="content school-admin-content" id="main-content" tabindex="-1">
    <section class="page-heading" id="overview">
        <div><div class="eyebrow"><i></i> Tuesday, {{ now()->format('d F Y') }}</div><h1>Good morning, Alex</h1><p>Here’s what’s happening at {{ $school->name }} today. Keep your team, students and families moving together.</p></div>
        <div class="heading-actions"><a class="btn btn-quiet" href="{{ route('school-admin.dashboard', ['section' => 'reports']) }}"><svg class="icon icon-sm"><use href="#icon-chart"/></svg> View reports</a><a class="btn btn-primary" href="{{ route('school-admin.dashboard', ['section' => 'quick-actions']) }}"><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Quick action</a></div>
    </section>

    <section class="school-admin-status"><div><span class="school-admin-status__dot"></span><strong>School operations are running smoothly</strong><p>All branches connected · Last sync 2 minutes ago</p></div><span class="school-admin-status__badge">2026 / 27</span></section>

    <section class="metrics school-admin-metrics" aria-label="School overview metrics">
        @foreach ($metrics as $metric)
            <div class="metric"><div class="metric-icon {{ $metric['tone'] }}"><svg class="icon"><use href="#icon-{{ $metric['icon'] }}"/></svg></div><div class="metric-copy"><strong>{{ $metric['value'] }}</strong><span>{{ $metric['label'] }}</span></div></div>
        @endforeach
    </section>

    <section class="school-admin-quick-actions" id="quick-actions" aria-labelledby="quick-actions-title">
        <div class="section-heading"><div><h2 id="quick-actions-title">Quick actions</h2><p>Jump into the tasks you do most often.</p></div></div>
        <div class="quick-action-grid">
            <a href="{{ route('school-admin.attendance.student') }}"><span class="quick-action-icon blue"><svg class="icon"><use href="#icon-check"/></svg></span><strong>Mark attendance</strong><small>Student attendance</small></a>
            <a href="{{ route('school-admin.dashboard', ['section' => 'applications']) }}"><span class="quick-action-icon purple"><svg class="icon"><use href="#icon-plus"/></svg></span><strong>New admission</strong><small>Create application</small></a>
            <a href="{{ route('school-admin.dashboard', ['section' => 'announcements']) }}"><span class="quick-action-icon orange"><svg class="icon"><use href="#icon-bell"/></svg></span><strong>Send announcement</strong><small>Reach your school</small></a>
            <a href="{{ route('school-admin.dashboard', ['section' => 'reports']) }}"><span class="quick-action-icon green"><svg class="icon"><use href="#icon-chart"/></svg></span><strong>View reports</strong><small>Academic insights</small></a>
        </div>
    </section>

    <section class="bottom-grid school-admin-dashboard-grid">
        <div class="panel"><div class="panel-heading"><div><h2>Today’s attendance</h2><p class="panel-subtitle">Across all branches</p></div><a href="{{ route('school-admin.attendance.student') }}">Details</a></div><div class="admin-progress-list"><div><div><span>Students present</span><strong>1,173 / 1,240</strong></div><div class="admin-progress"><span style="width:94.6%"></span></div></div><div><div><span>Staff present</span><strong>82 / 86</strong></div><div class="admin-progress admin-progress--green"><span style="width:95.3%"></span></div></div><div><div><span>Leave requests</span><strong>8 awaiting review</strong></div><div class="admin-progress admin-progress--orange"><span style="width:32%"></span></div></div></div></div>
        <div class="panel"><div class="panel-heading"><div><h2>Admissions pipeline</h2><p class="panel-subtitle">Current academic year</p></div><a href="{{ route('school-admin.dashboard', ['section' => 'applications']) }}">Open</a></div><div class="admin-pipeline"><div><strong>32</strong><span>Applications</span></div><div><strong>18</strong><span>Under review</span></div><div><strong>9</strong><span>Approved</span></div><div><strong>5</strong><span>Awaiting docs</span></div></div></div>
    </section>

    <section class="bottom-grid school-admin-dashboard-grid">
        <div class="panel"><div class="panel-heading"><div><h2>Upcoming schedule</h2><p class="panel-subtitle">Today, 22 October</p></div><a href="{{ route('school-admin.dashboard', ['section' => 'class-timetable']) }}">View timetable</a></div><div class="admin-schedule"><div><span class="schedule-time">09:00</span><span class="schedule-dot blue"></span><div><strong>Term 2 staff briefing</strong><small>Conference room · All staff</small></div></div><div><span class="schedule-time">11:30</span><span class="schedule-dot purple"></span><div><strong>Year 8 parent meeting</strong><small>Northbridge campus · 24 parents</small></div></div><div><span class="schedule-time">15:00</span><span class="schedule-dot orange"></span><div><strong>Science lab inspection</strong><small>Riverside branch · Facilities</small></div></div></div></div>
        <div class="panel"><div class="panel-heading"><div><h2>Needs your attention</h2><p class="panel-subtitle">Tasks and notifications</p></div><a href="{{ route('school-admin.dashboard', ['section' => 'notifications']) }}">View all</a></div><div class="admin-attention"><a href="{{ route('school-admin.dashboard', ['section' => 'approvals']) }}"><span class="attention-icon orange">!</span><span><strong>8 leave requests</strong><small>Waiting for approval</small></span><svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a><a href="{{ route('school-admin.dashboard', ['section' => 'complaints']) }}"><span class="attention-icon red">3</span><span><strong>3 open complaints</strong><small>Need a response today</small></span><svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a><a href="{{ route('school-admin.dashboard', ['section' => 'stock']) }}"><span class="attention-icon blue"><svg class="icon icon-sm"><use href="#icon-store"/></svg></span><span><strong>Stock review due</strong><small>Inventory count this week</small></span><svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a></div></div>
    </section>
</main>
