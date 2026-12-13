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

$attributes = array_merge(
    $attributes->except(['class'])->toArray(),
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
            const wrapper = document.currentScript?.closest('[data-dropdown]');
            if (!wrapper) return;
            
            const trigger = wrapper.querySelector('[data-dropdown-trigger]');
            const panel = wrapper.querySelector('[role="menu"]');
            
            if (!trigger || !panel) return;
            
            let isOpen = false;
            
            const open = () => {
                isOpen = true;
                panel.hidden = false;
                trigger.setAttribute('aria-expanded', 'true');
                positionPanel();
            };
            
            const close = () => {
                isOpen = false;
                panel.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
            };
            
            const toggle = () => isOpen ? close() : open();
            
            const positionPanel = () => {
                const rect = trigger.getBoundingClientRect();
                const panelRect = panel.getBoundingClientRect();
                const viewportWidth = window.innerWidth;
                const viewportHeight = window.innerHeight;
                
                let top = rect.bottom + {{ $offset }};
                let left = rect.left;
                
                // Adjust for right alignment
                if ('{{ $align }}' === 'right') {
                    left = rect.right - panelRect.width;
                } else if ('{{ $align }}' === 'center') {
                    left = rect.left + (rect.width - panelRect.width) / 2;
                }
                
                // Keep within viewport
                if (left < 8) left = 8;
                if (left + panelRect.width > viewportWidth - 8) {
                    left = viewportWidth - panelRect.width - 8;
                }
                if (top + panelRect.height > viewportHeight - 8) {
                    top = rect.top - panelRect.height - {{ $offset }};
                }
                
                panel.style.top = top + 'px';
                panel.style.left = left + 'px';
            };
            
            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                toggle();
            });
            
            document.addEventListener('click', (e) => {
                if (!wrapper.contains(e.target)) {
                    close();
                }
            });
            
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    close();
                }
            });
            
            window.addEventListener('resize', () => {
                if (isOpen) positionPanel();
            });
        })();
    </script>
@endpush