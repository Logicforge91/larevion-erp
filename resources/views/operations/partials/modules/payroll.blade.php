@if (auth()->user()?->role === 'hr' && in_array($screen, ['salary-structure', 'payroll-run', 'approvals', 'payslip'], true))
    @include('operations.partials.modules.hr-listing')
@else
    @include('operations.partials.screen')
@endif
