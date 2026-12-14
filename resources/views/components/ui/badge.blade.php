@props([
    'status' => null,
    'variant' => null,
    'tone' => null,
    'size' => 'md',
    'dot' => true,
    'icon' => null,
    'href' => null,
])

@php
    // Canonical badge. `status` is the historic API; `variant`/`tone` are
    // accepted aliases so former edunexa.badge callers migrate unchanged.
    $variantMap = [
        'default' => 'neutral', 'primary' => 'information', 'secondary' => 'neutral',
        'info' => 'information', 'outline' => 'neutral',
    ];
    $resolvedStatus = $status ?? $tone ?? ($variant !== null ? ($variantMap[$variant] ?? $variant) : 'neutral');
    $tag = $href ? 'a' : 'span';
    $badgeAttributes = $attributes->merge([
        'class' => trim("ui-badge ui-badge--{$resolvedStatus} ui-badge--{$size}"),
    ]);
    if ($href) {
        $badgeAttributes = $badgeAttributes->merge(['href' => $href]);
    }
@endphp

<{{ $tag }} {{ $badgeAttributes }}>
    @if ($dot)<span class="ui-badge__dot" aria-hidden="true"></span>@endif
    @if ($icon)<svg class="ui-icon icon-sm" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>@endif
    {{ $slot }}
</{{ $tag }}>
