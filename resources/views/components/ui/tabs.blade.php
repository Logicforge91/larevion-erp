@props([
    'tabs' => [],
    'active' => null,
    'variant' => 'default',
    'fullWidth' => false,
    'animated' => true,
])

<?php
$variantClasses = [
    'default' => 'ex-tabs',
    'pills' => 'ex-tabs ex-tabs-pills',
    'underline' => 'ex-tabs ex-tabs-underline',
    'enclosed' => 'ex-tabs ex-tabs-enclosed',
];

$classes = [
    $variantClasses[$variant] ?? $variantClasses['default'],
    $fullWidth ? 'ex-tabs-full' : '',
    $animated ? 'ex-tabs-animated' : '',
];

$attributes = $attributes->except(['class', 'role'])->merge(
    ['class' => implode(' ', array_filter($classes))]
);

$activeTab = $active ?? ($tabs[0]['key'] ?? null);
?>

<div {{ $attributes }}>
    <div class="ex-tabs__list" role="tablist">
        @foreach($tabs as $tab)
            @php
                $isActive = $tab['key'] === $activeTab;
                $tabId = $tab['key'] . '-tab';
                $panelId = $tab['key'] . '-panel';
            @endphp
            <button
                type="button"
                role="tab"
                id="{{ $tabId }}"
                class="ex-tabs__tab {{ $isActive ? 'is-active' : '' }}"
                aria-selected="{{ $isActive ? 'true' : 'false' }}"
                aria-controls="{{ $panelId }}"
                tabindex="{{ $isActive ? '0' : '-1' }}"
                data-tab="{{ $tab['key'] }}"
                {{ ($tab['disabled'] ?? false) ? 'disabled aria-disabled="true"' : '' }}
            >
                @if(isset($tab['icon']))
                    <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $tab['icon'] }}"/></svg>
                @endif
                <span>{{ $tab['label'] }}</span>
                @if(isset($tab['badge']))
                    <span class="ex-badge ex-badge-sm">{{ $tab['badge'] }}</span>
                @endif
            </button>
        @endforeach
    </div>
    
    @if($animated)
        <div class="ex-tabs__indicator" aria-hidden="true"></div>
    @endif
    
    <div class="ex-tabs__panels">
        @foreach($tabs as $tab)
            @php
                $isActive = $tab['key'] === $activeTab;
                $panelId = $tab['key'] . '-panel';
            @endphp
            <div
                role="tabpanel"
                id="{{ $panelId }}"
                class="ex-tabs__panel {{ $isActive ? 'is-active' : '' }}"
                aria-labelledby="{{ $tab['key'] }}-tab"
                @hidden(! $isActive)
            >
                @if(is_string($tab['content'] ?? null))
                    {{ $tab['content'] }}
                @else
                    {{ $tab['content'] ?? '' }}
                @endif
            </div>
        @endforeach
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const tabsContainers = document.querySelectorAll('.ex-tabs:not([data-initialized])');
            tabsContainers.forEach(container => {
                container.setAttribute('data-initialized', 'true');
                
                const tabs = container.querySelectorAll('[role="tab"]');
                const panels = container.querySelectorAll('[role="tabpanel"]');
                const indicator = container.querySelector('.ex-tabs__indicator');
                
                const activateTab = (tab) => {
                    const key = tab.dataset.tab;
                    
                    tabs.forEach(t => {
                        t.classList.toggle('is-active', t === tab);
                        t.setAttribute('aria-selected', t === tab);
                        t.tabIndex = t === tab ? 0 : -1;
                    });
                    
                    panels.forEach(p => {
                        const isActive = p.id === key + '-panel';
                        p.classList.toggle('is-active', isActive);
                        p.hidden = !isActive;
                    });
                    
                    if (indicator && tab) {
                        const rect = tab.getBoundingClientRect();
                        const containerRect = container.getBoundingClientRect();
                        indicator.style.width = rect.width + 'px';
                        indicator.style.left = (rect.left - containerRect.left) + 'px';
                    }
                };
                
                // Initialize indicator position
                const positionIndicator = () => {
                    const current = container.querySelector('[role="tab"].is-active');
                    if (!current || !indicator) return;
                    const rect = current.getBoundingClientRect();
                    const containerRect = container.getBoundingClientRect();
                    indicator.style.width = rect.width + 'px';
                    indicator.style.left = (rect.left - containerRect.left) + 'px';
                };
                positionIndicator();
                window.addEventListener('resize', positionIndicator);
                
                tabs.forEach(tab => {
                    tab.addEventListener('click', () => {
                        if (!tab.disabled) {
                            activateTab(tab);
                        }
                    });
                    
                    tab.addEventListener('keydown', (e) => {
                        const index = Array.from(tabs).indexOf(tab);
                        let newIndex = index;
                        
                        if (e.key === 'ArrowRight') newIndex = (index + 1) % tabs.length;
                        else if (e.key === 'ArrowLeft') newIndex = (index - 1 + tabs.length) % tabs.length;
                        else if (e.key === 'Home') newIndex = 0;
                        else if (e.key === 'End') newIndex = tabs.length - 1;
                        
                        if (newIndex !== index && !tabs[newIndex].disabled) {
                            e.preventDefault();
                            activateTab(tabs[newIndex]);
                            tabs[newIndex].focus();
                        }
                    });
                });
            });
        })();
    </script>
@endpush