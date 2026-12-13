@props([
    'id' => null,
    'message' => '',
    'type' => 'info',
    'title' => null,
    'duration' => 5000,
    'action' => null,
    'actionLabel' => 'Action',
    'actionHref' => null,
    'dismissible' => true,
])

<?php
$typeClasses = [
    'info' => 'ex-toast-info',
    'success' => 'ex-toast-success',
    'warning' => 'ex-toast-warning',
    'danger' => 'ex-toast-danger',
    'error' => 'ex-toast-danger',
];

$iconMap = [
    'info' => 'info',
    'success' => 'check-circle',
    'warning' => 'warning',
    'danger' => 'alert-circle',
    'error' => 'alert-circle',
];

$classes = [
    'ex-toast',
    $typeClasses[$type] ?? $typeClasses['info'],
];

$attributes = array_merge(
    $attributes->except(['class', 'role'])->toArray(),
    ['class' => implode(' ', array_filter($classes)), 'role' => 'alert', 'aria-live' => 'polite', 'data-toast-duration' => $duration]
);

$iconName = $iconMap[$type] ?? 'info';
$id = $id ?? 'toast-' . uniqid();
?>

<div {{ $attributes->merge(['id' => $id]) }}>
    <div class="ex-toast__icon" aria-hidden="true">
        <svg class="icon"><use href="#icon-{{ $iconName }}"/></svg>
    </div>
    
    <div class="ex-toast__content">
        @if($title)
            <strong class="ex-toast__title">{{ $title }}</strong>
        @endif
        <p class="ex-toast__message">{{ $message }}</p>
    </div>
    
    @if($action && $actionHref)
        <a href="{{ $actionHref }}" class="ex-toast__action">{{ $actionLabel }}</a>
    @endif
    
    @if($dismissible)
        <button type="button" class="ex-toast__dismiss" aria-label="Dismiss">
            <svg class="icon" aria-hidden="true"><use href="#icon-close"/></svg>
        </button>
    @endif
</div>

@push('scripts')
    <script>
        (() => {
            const toast = document.currentScript?.closest('.ex-toast');
            if (!toast || toast.hasAttribute('data-initialized')) return;
            toast.setAttribute('data-initialized', 'true');
            
            const duration = parseInt(toast.dataset.toastDuration || '5000', 10);
            const dismissBtn = toast.querySelector('.ex-toast__dismiss');
            
            const dismiss = () => {
                toast.style.animation = 'ex-toast-slide-out 200ms ease forwards';
                setTimeout(() => toast.remove(), 200);
            };
            
            dismissBtn?.addEventListener('click', dismiss);
            
            if (duration > 0) {
                setTimeout(dismiss, duration);
            }
            
            // Pause on hover
            toast.addEventListener('mouseenter', () => toast.dataset.paused = 'true');
            toast.addEventListener('mouseleave', () => delete toast.dataset.paused);
        })();
    </script>
@endpush