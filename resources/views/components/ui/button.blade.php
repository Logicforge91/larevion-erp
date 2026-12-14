@props([
    'variant' => 'primary',
    'type' => 'button',
    'icon' => null,
    'iconPosition' => 'left',
    'loading' => false,
    'disabled' => false,
    'size' => 'md',
    'href' => null,
    'fullWidth' => false,
])

@php
    // Canonical button. `href` renders a link styled as a button; variant
    // and size names match the former edunexa.button API.
    $variantMap = ['ghost' => 'ghost', 'link' => 'link', 'secondary' => 'secondary', 'success' => 'success', 'warning' => 'warning', 'danger' => 'danger', 'outline' => 'outline', 'quiet' => 'quiet', 'text' => 'text', 'primary' => 'primary'];
    $resolvedVariant = $variantMap[$variant] ?? 'primary';
    $sizeClass = $size !== 'md' ? ' ui-button--'.$size : '';
    $widthClass = $fullWidth ? ' w-100' : '';
    if ($loading && $icon === null) {
        // Loading keeps the label; the spinner replaces the icon slot.
    }
@endphp

@if ($href)
    <a
        href="{{ $href }}"
        {{ $attributes->merge(['class' => "ui-button ui-button--{$resolvedVariant}{$sizeClass}{$widthClass}"])->class(['is-loading' => $loading]) }}
        @if ($disabled || $loading) aria-disabled="true" tabindex="-1" @endif
        @if ($loading) aria-busy="true" @endif
    >
        @if ($loading)
            <span class="ui-spinner" aria-hidden="true"></span>
        @elseif ($icon && $iconPosition === 'left')
            <svg class="ui-icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>
        @endif
        <span>{{ $slot }}</span>
        @if ($icon && $iconPosition === 'right' && ! $loading)
            <svg class="ui-icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>
        @endif
    </a>
@else
    <button
        type="{{ $type }}"
        {{ $attributes->merge(['class' => "ui-button ui-button--{$resolvedVariant}{$sizeClass}{$widthClass}"])->class(['is-loading' => $loading]) }}
        @disabled($disabled || $loading)
        @if ($loading) aria-busy="true" @endif
    >
        @if ($loading)
            <span class="ui-spinner" aria-hidden="true"></span>
        @elseif ($icon && $iconPosition === 'left')
            <svg class="ui-icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>
        @endif
        <span>{{ $slot }}</span>
        @if ($icon && $iconPosition === 'right' && ! $loading)
            <svg class="ui-icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>
        @endif
    </button>
@endif
