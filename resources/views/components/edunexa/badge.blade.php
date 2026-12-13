@props([
    'variant' => 'default',
    'size' => 'md',
    'dot' => false,
    'icon' => null,
    'removable' => false,
    'href' => null,
])

<?php
$variantClasses = [
    'default' => 'ex-badge',
    'primary' => 'ex-badge ex-badge-primary',
    'secondary' => 'ex-badge ex-badge-secondary',
    'success' => 'ex-badge ex-badge-success',
    'warning' => 'ex-badge ex-badge-warning',
    'danger' => 'ex-badge ex-badge-danger',
    'info' => 'ex-badge ex-badge-info',
    'outline' => 'ex-badge ex-badge-outline',
];

$sizeClasses = [
    'sm' => 'ex-badge-sm',
    'md' => 'ex-badge-md',
    'lg' => 'ex-badge-lg',
];

$classes = [
    $variantClasses[$variant] ?? $variantClasses['default'],
    $sizeClasses[$size] ?? $sizeClasses['md'],
    $dot ? 'ex-badge-dot' : '',
    $icon ? 'ex-badge-icon' : '',
];

$attributes = array_merge(
    $attributes->except(['class', 'href'])->toArray(),
    ['class' => implode(' ', array_filter($classes))]
);

$isLink = $href !== null;
?>

@if($isLink)
    <a {{ $attributes->merge(['href' => $href]) }}>
        @if($dot)<span class="ex-badge__dot" aria-hidden="true"></span>@endif
        @if($icon)<svg class="ex-badge__icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>@endif
        <span class="ex-badge__label">{{ $slot }}</span>
        @if($removable)<button type="button" class="ex-badge__remove" aria-label="Remove">{{ $slot }}</button>@endif
    </a>
@else
    <span {{ $attributes }}>
        @if($dot)<span class="ex-badge__dot" aria-hidden="true"></span>@endif
        @if($icon)<svg class="ex-badge__icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>@endif
        <span class="ex-badge__label">{{ $slot }}</span>
        @if($removable)<button type="button" class="ex-badge__remove" aria-label="Remove"><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-close"/></svg></button>@endif
    </span>
@endif