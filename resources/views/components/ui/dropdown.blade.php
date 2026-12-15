@props([
    'trigger' => null,
    'align' => 'right',
    'width' => 'auto',
    'maxHeight' => '56vh',
    'offset' => 8,
])

<?php
$dropdownId = 'dropdown-' . uniqid();
$alignClasses = [
    'left' => 'ex-dropdown-left',
    'right' => 'ex-dropdown-right',
    'center' => 'ex-dropdown-center',
];

$classes = [
    'ex-dropdown',
    $alignClasses[$align] ?? $alignClasses['right'],
];

$attributes = $attributes->except(['class'])->merge(
    ['class' => implode(' ', array_filter($classes)), 'id' => $dropdownId, 'role' => 'menu', 'hidden' => true]
);
?>

<div class="ex-dropdown-wrapper" data-dropdown>
    {{-- Trigger --}}
    <div class="ex-dropdown-trigger" data-dropdown-trigger>
        {{ $trigger ?? $attributes['trigger'] ?? '<button class="ex-btn ex-btn-ghost ex-btn-sm" type="button" aria-haspopup="menu" aria-expanded="false">Menu<svg class="icon icon-sm" aria-hidden="true"><use href="#icon-chevron"/></svg></button>' }}
    </div>
    
    {{-- Panel --}}
    <div {{ $attributes }} style="max-height: {{ $maxHeight }}; width: {{ $width }};">
        <div class="ex-dropdown-panel">
            {{ $slot }}
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            // Bind by panel id: pushed scripts render outside the wrapper, so
            // document.currentScript.closest('[data-dropdown]') never matches.
            // Positioning is CSS-driven (.ex-dropdown absolute in the wrapper);
            // the previous viewport-coordinate math fought those rules.
            const panel = document.getElementById('{{ $dropdownId }}');
            if (!panel) return;

            const wrapper = panel.closest('[data-dropdown]');
            const triggerZone = wrapper?.querySelector('[data-dropdown-trigger]');
            const toggleButton = triggerZone?.querySelector('button, a[href], [tabindex]') ?? triggerZone;

            const close = (focusToggle = false) => {
                panel.hidden = true;
                toggleButton?.setAttribute('aria-expanded', 'false');
                if (focusToggle) toggleButton?.focus?.();
            };
            const open = () => {
                panel.hidden = false;
                toggleButton?.setAttribute('aria-expanded', 'true');
            };

            triggerZone?.addEventListener('click', (event) => {
                event.stopPropagation();
                panel.hidden ? open() : close();
            });

            wrapper?.addEventListener('click', (event) => {
                if (!triggerZone?.contains(event.target) && event.target.closest('a[href], button')) {
                    close();
                }
            });

            document.addEventListener('click', (event) => {
                if (wrapper && !wrapper.contains(event.target)) close();
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !panel.hidden) close(true);
            });
        })();
    </script>
@endpush