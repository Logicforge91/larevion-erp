@if ($screen === 'employee-list')
    @include('operations.partials.modules.hr-employee-list')
@elseif ($screen === 'create-employee')
    @include('operations.partials.modules.hr-create-employee')
@elseif ($screen === 'departments')
    @include('operations.partials.modules.hr-departments')
@else
    @include('operations.partials.screen')
@endif
