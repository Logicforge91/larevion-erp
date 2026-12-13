@props([
    'user' => null,
    'workspace' => null,
    'avatar' => null,
    'name' => null,
    'role' => null,
    'items' => [],
    'dividerBefore' => null,
])

<?php
$dropdownId = 'user-menu-' . uniqid();
?>

<div class="ex-menu" data-dropdown>
    <button class="ex-user-btn" type="button" data-dropdown-trigger aria-haspopup="menu" aria-expanded="false" aria-label="Account menu">
        <x-edunexa.avatar :src="$avatar" :name="$name" size="sm" />
        <span class="ex-user-btn__copy">
            <strong>{{ $name }}</strong>
            @if($workspace)
                <span>{{ $workspace }}</span>
            @endif
        </span>
        <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-chevron"/></svg>
    </button>
    
    <div class="ex-menu-panel" data-dropdown-panel role="menu" hidden style="width: min(280px, calc(100vw - 28px));">
        <div class="ex-menu-panel__head">
            <strong>{{ $name }}</strong>
            @if($role)
                <span>{{ $role }}</span>
            @endif
        </div>
        
        @foreach($items as $item)
            @if($item === 'divider' || $item['type'] === 'divider')
                <hr class="ex-menu-divider" role="separator">
            @else
                @php
                    $href = $item['href'] ?? '#';
                    $label = $item['label'] ?? 'Item';
                    $icon = $item['icon'] ?? 'settings';
                    $description = $item['description'] ?? null;
                    $danger = $item['danger'] ?? false;
                    $external = $item['external'] ?? false;
                @endphp
                <a href="{{ $href }}" class="ex-menu-item {{ $danger ? 'ex-menu-item-danger' : '' }}" role="menuitem" {{ $external ? 'target="_blank" rel="noopener noreferrer"' : '' }}>
                    <span class="ex-menu-item__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg></span>
                    <span class="ex-menu-item__copy">
                        <strong>{{ $label }}</strong>
                        @if($description)<small>{{ $description }}</small>@endif
                    </span>
                </a>
            @endif
        @endforeach
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const wrappers = document.querySelectorAll('[data-dropdown]:not([data-initialized])');
            wrappers.forEach(wrapper => {
                wrapper.setAttribute('data-initialized', 'true');
                
                const trigger = wrapper.querySelector('[data-dropdown-trigger]');
                const panel = wrapper.querySelector('[data-dropdown-panel]');
                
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
                    
                    let top = rect.bottom + 8;
                    let left = rect.right - panelRect.width;
                    
                    if (left < 8) left = 8;
                    if (left + panelRect.width > viewportWidth - 8) {
                        left = viewportWidth - panelRect.width - 8;
                    }
                    if (top + panelRect.height > viewportHeight - 8) {
                        top = rect.top - panelRect.height - 8;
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
            });
        })();
    </script>
@endpush