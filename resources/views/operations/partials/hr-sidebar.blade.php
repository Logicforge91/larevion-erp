<aside class="sidebar hr-figma-sidebar" id="{{ isset($role) && $role === 'hr' ? 'portalSidebar' : 'schoolAdminSidebar' }}">
    <div class="hr-figma-brand"><span>S</span><strong>SchoolOS</strong></div><p>HR</p><small>WORKSPACE</small>
    @if(isset($role) && $role === 'hr')<button class="hr-figma-sidebar__close" id="portalClose" type="button" aria-label="Close navigation">×</button>@endif
    @php($hrLinks = [
        'employee-list' => ['Employees', 'hr', 'employee-list'], 'departments' => ['Departments', 'hr', 'departments'], 'designations' => ['Designations', 'hr', 'designations'],
        'onboarding' => ['Onboarding', 'hr', 'onboarding'], 'offboarding' => ['Offboarding', 'hr', 'offboarding'], 'staff-attendance' => ['Staff attendance', 'attendance', 'staff'],
        'leave' => ['Leave requests', 'hr', 'leave'], 'salary-structure' => ['Salary structures', 'payroll', 'salary-structure'], 'payroll-run' => ['Payroll', 'payroll', 'payroll-run'],
        'approvals' => ['Payroll approvals', 'payroll', 'approvals'], 'payslip' => ['Payslips', 'payroll', 'payslip'], 'reports' => ['Reports', 'reports', 'hr-payroll'],
    ])
    <nav aria-label="HR workspace"><a class="{{ $screen === 'dashboard' ? 'active' : '' }}" href="{{ route('hr.portal') }}">Dashboard</a>@foreach($hrLinks as $key => [$label, $linkModule, $linkScreen])<a class="{{ $screen === $key ? 'active' : '' }}" href="{{ $linkModule === 'attendance' ? route('school-admin.attendance.screen', ['screen' => $linkScreen]) : route('school-admin.operations.screen', ['module' => $linkModule, 'screen' => $linkScreen]) }}">{{ $label }}</a>@endforeach</nav>
</aside>
