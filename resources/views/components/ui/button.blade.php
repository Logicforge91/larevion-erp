@props([
    'variant' => 'primary',
    'type' => 'button',
    'icon' => null,
    'loading' => false,
    'disabled' => false,
])

<button
    type="{{ $type }}"
    {{ $attributes->merge(['class' => "ui-button ui-button--{$variant}"])->class(['is-loading' => $loading]) }}
    @disabled($disabled || $loading)
    @if($loading) aria-busy="true" @endif
>
    @if($loading)
        <span class="ui-spinner" aria-hidden="true"></span>
    @elseif($icon)
        <svg class="ui-icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>
    @endif
    <span>{{ $slot }}</span>
</button>
