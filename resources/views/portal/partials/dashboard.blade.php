@if (view()->exists('portal.partials.dashboard-' . $role))
    @include('portal.partials.dashboard-' . $role)
@else
    @include('portal.partials.dashboard-generic')
@endif
