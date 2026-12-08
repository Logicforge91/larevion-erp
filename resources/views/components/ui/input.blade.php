@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
    'help' => null,
    'error' => null,
    'value' => null,
])

<div class="ui-field {{ $error ? 'has-error' : '' }}">
    @if($label)
        <label class="ui-field__label" for="{{ $attributes->get('id', $name) }}">{{ $label }}</label>
    @endif
    <input
        id="{{ $attributes->get('id', $name) }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $value }}"
        {{ $attributes->except(['id', 'class'])->merge(['class' => 'ui-field__input']) }}
    >
    @if($error)
        <span class="ui-field__message">{{ $error }}</span>
    @elseif($help)
        <span class="ui-field__message">{{ $help }}</span>
    @endif
</div>
