@if ($screen === 'employee-list')
    @include('operations.partials.modules.hr-employee-list')
@elseif (in_array($screen, ['departments', 'designations', 'onboarding', 'offboarding', 'leave'], true))
    @include('operations.partials.modules.hr-listing')
@elseif ($screen === 'create-employee')
    @include('operations.partials.modules.hr-create-employee')
@else
    @include('operations.partials.screen')
@endif
