@props([
    'tabs' => [],
    'active' => null,
    'variant' => 'default',
    'fullWidth' => false,
    'animated' => true,
    'label' => 'Sections',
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
    <div class="ex-tabs__list" role="tablist" aria-label="{{ $label }}">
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
    @vite('resources/js/tabs.js')
@endpush
