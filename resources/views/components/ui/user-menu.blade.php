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
        <x-ui.avatar :src="$avatar" :name="$name" size="sm" />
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
    @vite('resources/js/user-menu.js')
@endpush