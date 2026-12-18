@props([
    'id' => null,
    'title' => null,
    'description' => null,
    'size' => 'md',
    'closeable' => true,
    'centered' => false,
    'scrollable' => false,
    'backdrop' => true,
    'backdropClose' => true,
    'focusTrap' => true,
])

<?php
$id = $id ?? 'modal-' . uniqid();
$sizeClasses = [
    'sm' => 'ex-modal-sm',
    'md' => 'ex-modal-md',
    'lg' => 'ex-modal-lg',
    'xl' => 'ex-modal-xl',
    'full' => 'ex-modal-full',
];

$classes = [
    'ex-modal',
    $sizeClasses[$size] ?? $sizeClasses['md'],
    $centered ? 'ex-modal-centered' : '',
    $scrollable ? 'ex-modal-scrollable' : '',
];

$attributes = $attributes->except(['class', 'id'])->merge(
    ['class' => implode(' ', array_filter($classes)), 'id' => $id, 'role' => 'dialog', 'aria-modal' => 'true', 'aria-hidden' => 'true', 'inert' => true, 'aria-labelledby' => $title ? $id . '-title' : null, 'aria-describedby' => $description ? $id . '-description' : null]
);
?>

<div {{ $attributes }} hidden>
    @if($backdrop)
        <div class="ex-modal-backdrop" {{ $backdropClose ? 'data-modal-close' : '' }}></div>
    @endif
    
    <div class="ex-modal-panel" role="document">
        <div class="ex-modal-content">
            @if($title || $closeable)
                <header class="ex-modal-header">
                    @if($title)
                        <div class="ex-modal-title-wrap">
                            <h2 id="{{ $id }}-title" class="ex-modal-title">{{ $title }}</h2>
                            @if($description)
                                <p id="{{ $id }}-description" class="ex-modal-description">{{ $description }}</p>
                            @endif
                        </div>
                    @endif
                    @if($closeable)
                        <button type="button" class="ex-modal-close" data-modal-close aria-label="Close{{ $title ? ' '.$title : '' }}">
                            <svg class="icon" aria-hidden="true"><use href="#icon-close"/></svg>
                        </button>
                    @endif
                </header>
            @endif
            
            <div class="ex-modal-body">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const modal = document.getElementById('{{ $id }}');
            if (!modal) return;
            
            const closeButtons = modal.querySelectorAll('[data-modal-close]');
            const focusableElements = 'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
            let previousFocus = null;
            
            const open = () => {
                previousFocus = document.activeElement;
                modal.hidden = false;
                modal.removeAttribute('inert');
                document.body.classList.add('modal-open');
                modal.setAttribute('aria-hidden', 'false');
                
                // Focus first focusable element
                const firstFocusable = modal.querySelector(focusableElements);
                firstFocusable?.focus();
            };
            
            const close = () => {
                modal.hidden = true;
                modal.setAttribute('inert', '');
                document.body.classList.remove('modal-open');
                modal.setAttribute('aria-hidden', 'true');
                previousFocus?.focus?.();
            };
            
            closeButtons.forEach(btn => btn.addEventListener('click', close));
            
            modal.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    close();
                    return;
                }
                
                if (event.key === 'Tab') {
                    const focusable = [...modal.querySelectorAll(focusableElements)];
                    const first = focusable.at(0);
                    const last = focusable.at(-1);
                    
                    if (event.shiftKey && document.activeElement === first) {
                        event.preventDefault();
                        last?.focus();
                    } else if (!event.shiftKey && document.activeElement === last) {
                        event.preventDefault();
                        first?.focus();
                    }
                }
            });
            
            // Expose open/close methods
            window.Modal = window.Modal || {};
            window.Modal['{{ $id }}'] = { open, close };
        })();
    </script>
@endpush
