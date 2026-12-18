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
            const menuItems = () => [...panel.querySelectorAll('a[href], button:not([disabled])')];

            toggleButton?.setAttribute('aria-controls', panel.id);
            toggleButton?.setAttribute('aria-haspopup', 'menu');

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

            toggleButton?.addEventListener('keydown', (event) => {
                if (!['ArrowDown', 'Enter', ' '].includes(event.key)) return;
                event.preventDefault();
                if (panel.hidden) {
                    open();
                    menuItems()[0]?.focus();
                } else if (event.key === 'ArrowDown') {
                    menuItems()[0]?.focus();
                }
            });

            panel.addEventListener('keydown', (event) => {
                const items = menuItems();
                const index = items.indexOf(document.activeElement);
                if (event.key === 'Escape') {
                    event.preventDefault();
                    close(true);
                } else if (event.key === 'ArrowDown' && items.length) {
                    event.preventDefault();
                    items[(index + 1) % items.length]?.focus();
                } else if (event.key === 'ArrowUp' && items.length) {
                    event.preventDefault();
                    items[(index - 1 + items.length) % items.length]?.focus();
                } else if (event.key === 'Home' && items.length) {
                    event.preventDefault();
                    items[0]?.focus();
                } else if (event.key === 'End' && items.length) {
                    event.preventDefault();
                    items.at(-1)?.focus();
                } else if (event.key === 'Tab') {
                    close();
                }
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
