@props(['portal'])

@php
    $portalHref = $portal['href'] ?? match ($portal['name']) {
        'School Admin Portal' => route('school-admin.dashboard'),
        'Teacher Portal' => route('teacher.portal'),
        'Student Portal' => route('student.portal'),
        'Parent Portal' => route('parent.portal'),
        'Principal Portal' => route('principal.portal'),
        'Accountant Portal' => route('accountant.portal'),
        'HR Portal' => route('hr.portal'),
        'Vendor Portal' => route('vendor.dashboard'),
        'Marketplace' => route('marketplace.home'),
        'School Public Website' => route('school.public'),
        default => route('dashboard'),
    };
@endphp

<a class="portal-card" href="{{ $portalHref }}">
    <div class="portal-top">
        <div class="portal-icon {{ $portal['tone'] }}" aria-hidden="true">
            <svg class="icon"><use href="#icon-{{ $portal['icon'] }}"/></svg>
        </div>
        <div class="portal-platforms" aria-label="Available on {{ implode(' and ', $portal['platforms']) }}">
            @foreach ($portal['platforms'] as $platform)
                <span class="platform">{{ $platform }}</span>
            @endforeach
        </div>
    </div>
    <h3>{{ $portal['name'] }}</h3>
    <p>{{ $portal['description'] }}</p>
    <div class="portal-action"><span>Open experience</span><svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></div>
</a>
