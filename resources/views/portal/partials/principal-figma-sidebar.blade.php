<aside class="sidebar hr-figma-sidebar principal-figma-sidebar" id="portalSidebar" aria-label="Principal navigation">
    <div class="hr-figma-brand"><span>S</span><strong>SchoolOS</strong></div><p>Principal</p><small>WORKSPACE</small>
    <button class="hr-figma-sidebar__close" id="portalClose" type="button" aria-label="Close navigation">×</button>
    <nav aria-label="Principal workspace">
        <a class="active" href="{{ route('principal.portal') }}" aria-current="page">Dashboard</a>
        @php($principalPermissions = app(\App\Services\PermissionService::class))
        @if($principalPermissions->allowsAnyScope(auth()->user(), 'academics.view'))<a href="{{ route('school-admin.academics.screen', ['screen' => 'calendar']) }}">Academic calendar</a>@endif
        @if($principalPermissions->allowsAnyScope(auth()->user(), 'timetable.view'))<a href="{{ route('school-admin.timetable.index') }}">Timetable</a>@endif
        @if($principalPermissions->allowsAnyScope(auth()->user(), 'examinations.view'))<a href="{{ route('school-admin.examinations.screen', ['screen' => 'performance']) }}">Class performance</a>@endif
        @if($principalPermissions->allowsAnyScope(auth()->user(), 'attendance.view'))<a href="{{ route('school-admin.attendance.index') }}">Attendance review</a>@endif
        @if($principalPermissions->allowsAnyScope(auth()->user(), 'lms.view'))<a href="{{ route('school-admin.operations.screen', ['module' => 'lms', 'screen' => 'lessons']) }}">Lesson plans</a>@endif
        @if($principalPermissions->allowsAnyScope(auth()->user(), 'examinations.view'))<a href="{{ route('school-admin.examinations.index') }}">Exams</a><a href="{{ route('school-admin.examinations.screen', ['screen' => 'verification']) }}">Marks review</a><a href="{{ route('school-admin.examinations.screen', ['screen' => 'publishing']) }}">Result publishing</a>@endif
        @if($principalPermissions->allowsAnyScope(auth()->user(), 'attendance.view'))<a href="{{ route('school-admin.attendance.screen', ['screen' => 'leave-approvals']) }}">Leave requests</a>@endif
        @if($principalPermissions->allowsAnyScope(auth()->user(), 'communication.view'))<a href="{{ route('school-admin.operations.screen', ['module' => 'communication', 'screen' => 'announcements']) }}">Academic notices</a>@endif
        @if($principalPermissions->allowsAnyScope(auth()->user(), 'reports.view'))<a href="{{ route('school-admin.operations.screen', ['module' => 'reports', 'screen' => 'academic-reports']) }}">Reports</a>@endif
    </nav>
</aside>
