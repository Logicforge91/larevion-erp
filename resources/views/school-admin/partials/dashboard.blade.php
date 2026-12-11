@php($role = auth()->user()?->role ?: 'school_admin')
@if ($role === 'librarian')
    @include('school-admin.partials.dashboard-librarian')
@elseif ($role === 'transport_manager')
    @include('school-admin.partials.dashboard-transport')
@elseif ($role === 'school_owner')
    @include('school-admin.partials.dashboard-owner')
@else
    @include('school-admin.partials.dashboard-school-admin')
@endif
