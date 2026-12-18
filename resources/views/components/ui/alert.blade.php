@props([
    'variant' => 'info',
    'title' => null,
    'dismissible' => false,
    'icon' => true,
    'iconCustom' => null,
])

<?php
$variantClasses = [
    'info' => 'ui-alert ui-alert--info ex-alert ex-alert-info',
    'success' => 'ui-alert ui-alert--success ex-alert ex-alert-success',
    'warning' => 'ui-alert ui-alert--warning ex-alert ex-alert-warning',
    'danger' => 'ui-alert ui-alert--danger ex-alert ex-alert-danger',
    'error' => 'ui-alert ui-alert--danger ex-alert ex-alert-danger',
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

$attributes = $attributes->except(['class', 'role'])->merge(
    ['class' => implode(' ', array_filter($classes)), 'role' => 'alert']
);

$iconName = $iconCustom ?? $iconMap[$variant] ?? 'info';

$stringify = static function (mixed $value): string {
    if (is_string($value) || is_numeric($value)) {
        return (string) $value;
    }

    if (is_array($value)) {
        return collect($value)->flatten()->filter(fn (mixed $item): bool => is_string($item) || is_numeric($item))->implode(' · ');
    }

    return '';
};

$message = is_array($slot) ? $stringify($slot) : $slot;
?>

<div {{ $attributes }}>
    @if($icon)
        <div class="ex-alert__icon" aria-hidden="true">
            <svg class="icon"><use href="#icon-{{ $iconName }}"/></svg>
        </div>
    @endif
    
    <div class="ex-alert__content">
        @if($title)
            <strong class="ex-alert__title">{{ $stringify($title) }}</strong>
        @endif
        <div class="ex-alert__message">
            @if(is_array($slot))
                {{ $message }}
            @else
                {{ $slot }}
            @endif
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
