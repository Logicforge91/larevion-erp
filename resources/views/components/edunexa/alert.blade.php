@props([
    'variant' => 'info',
    'title' => null,
    'dismissible' => false,
    'icon' => true,
    'iconCustom' => null,
])

<?php
$variantClasses = [
    'info' => 'ex-alert ex-alert-info',
    'success' => 'ex-alert ex-alert-success',
    'warning' => 'ex-alert ex-alert-warning',
    'danger' => 'ex-alert ex-alert-danger',
    'error' => 'ex-alert ex-alert-danger',
];

$iconMap = [
    'info' => 'info',
    'success' => 'check-circle',
    'warning' => 'warning',
    'danger' => 'alert-circle',
    'error' => 'alert-circle',
];

$classes = [
    $variantClasses[$variant] ?? $variantClasses['info'],
    $dismissible ? 'ex-alert-dismissible' : '',
];

$attributes = array_merge(
    $attributes->except(['class', 'role'])->toArray(),
    ['class' => implode(' ', array_filter($classes)), 'role' => 'alert']
);

$iconName = $iconCustom ?? $iconMap[$variant] ?? 'info';
?>

<div {{ $attributes }}>
    @if($icon)
        <div class="ex-alert__icon" aria-hidden="true">
            <svg class="icon"><use href="#icon-{{ $iconName }}"/></svg>
        </div>
    @endif
    
    <div class="ex-alert__content">
        @if($title)
            <strong class="ex-alert__title">{{ $title }}</strong>
        @endif
        <div class="ex-alert__message">
            {{ $slot }}
        </div>
    </div>
    
    @if($dismissible)
        <button type="button" class="ex-alert__dismiss" aria-label="Dismiss">
            <svg class="icon" aria-hidden="true"><use href="#icon-close"/></svg>
        </button>
    @endif
</div>

@if($dismissible)
@push('scripts')
    <script>
        (() => {
            const alerts = document.querySelectorAll('.ex-alert-dismissible:not([data-initialized])');
            alerts.forEach(alert => {
                alert.setAttribute('data-initialized', 'true');
                const dismissBtn = alert.querySelector('.ex-alert__dismiss');
                dismissBtn?.addEventListener('click', () => {
                    alert.style.animation = 'ex-alert-slide-out 200ms ease forwards';
                    setTimeout(() => alert.remove(), 200);
                });
            });
        })();
    </script>
@endpush
@endif