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

// role="alert" already implies aria-live="assertive" (and role="status"
// implies "polite"); specifying the opposite live value as well makes
// announcement behaviour undefined. Errors announce assertively,
// everything else politely — never both attributes at once.
$isUrgent = in_array($type, ['danger', 'error'], true);
$liveAttributes = $isUrgent
    ? ['role' => 'alert', 'aria-atomic' => 'true']
    : ['role' => 'status', 'aria-live' => 'polite', 'aria-atomic' => 'true'];

$attributes = $attributes->except(['class', 'role', 'aria-live', 'aria-atomic'])->merge(
    ['class' => implode(' ', array_filter($classes)), 'data-toast-duration' => $duration] + $liveAttributes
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
            let dismissTimer = null;

            const dismiss = () => {
                if (dismissTimer) clearTimeout(dismissTimer);
                toast.style.animation = 'ex-toast-slide-out 200ms ease forwards';
                setTimeout(() => toast.remove(), 200);
            };

            const scheduleDismiss = () => {
                if (duration > 0) dismissTimer = setTimeout(dismiss, duration);
            };

            dismissBtn?.addEventListener('click', dismiss);

            // Pause auto-dismiss while the user is interacting with the
            // toast (hover or keyboard focus) so its action stays reachable.
            const pause = () => { if (dismissTimer) clearTimeout(dismissTimer); };
            const resume = () => { pause(); scheduleDismiss(); };
            toast.addEventListener('mouseenter', pause);
            toast.addEventListener('mouseleave', resume);
            toast.addEventListener('focusin', pause);
            toast.addEventListener('focusout', resume);

            scheduleDismiss();
        })();
    </script>
@endpush