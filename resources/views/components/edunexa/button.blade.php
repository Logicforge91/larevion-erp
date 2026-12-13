@props([
    'variant' => 'primary',
    'size' => 'md',
    'disabled' => false,
    'loading' => false,
    'icon' => null,
    'iconPosition' => 'left',
    'fullWidth' => false,
    'as' => 'button',
    'type' => 'button',
    'href' => null,
])

<?php
$variantClasses = [
    'primary' => 'ex-btn-primary',
    'secondary' => 'ex-btn-secondary',
    'outline' => 'ex-btn-outline',
    'ghost' => 'ex-btn-ghost',
    'danger' => 'ex-btn-danger',
    'success' => 'ex-btn-success',
    'link' => 'ex-btn-link',
];

$sizeClasses = [
    'sm' => 'ex-btn-sm',
    'md' => 'ex-btn-md',
    'lg' => 'ex-btn-lg',
    'xl' => 'ex-btn-xl',
];

$classes = [
    'ex-btn',
    $variantClasses[$variant] ?? $variantClasses['primary'],
    $sizeClasses[$size] ?? $sizeClasses['md'],
    $disabled ? 'ex-btn-disabled' : '',
    $loading ? 'ex-btn-loading' : '',
    $fullWidth ? 'ex-btn-full' : '',
];

$attributes = array_merge(
    $attributes->except(['class', 'href', 'type'])->toArray(),
    ['class' => implode(' ', array_filter($classes))]
);

$isLink = $href !== null && in_array($as, ['a', 'button']);
?>

@if($isLink)
    <a {{ $attributes->merge(['href' => $href, 'role' => 'button', 'tabindex' => $disabled ? -1 : null]) }} {{ $disabled ? 'aria-disabled="true" tabindex="-1"' : '' }}>
        @if($icon && $iconPosition === 'left')<svg class="ex-btn-icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>@endif
        <span class="ex-btn-label">{{ $slot }}</span>
        @if($icon && $iconPosition === 'right')<svg class="ex-btn-icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>@endif
        @if($loading)<span class="ex-btn-spinner" aria-hidden="true"></span>@endif
    </a>
@else
    <button {{ $attributes->merge(['type' => $type, 'disabled' => $disabled]) }}>
        @if($icon && $iconPosition === 'left')<svg class="ex-btn-icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>@endif
        <span class="ex-btn-label">{{ $slot }}</span>
        @if($icon && $iconPosition === 'right')<svg class="ex-btn-icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>@endif
        @if($loading)<span class="ex-btn-spinner" aria-hidden="true"></span>@endif
    </button>
@endif