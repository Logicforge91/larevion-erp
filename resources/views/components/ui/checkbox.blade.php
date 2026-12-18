@props([
    'label' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'id' => null,
    'name' => null,
    'value' => '1',
    'checked' => false,
    'disabled' => false,
    'inline' => false,
    'switch' => false,
    'size' => 'md',
])

<?php
$id = $id ?? $name ?? 'checkbox-' . uniqid();
$classes = [
    'ex-field',
    $inline ? 'ex-field-inline' : '',
    $error ? 'ex-field-error' : '',
    $disabled ? 'ex-field-disabled' : '',
];

$inputClasses = [
    'ex-checkbox-input',
    $switch ? 'ex-switch-input' : '',
    "ex-checkbox-{$size}",
];

$attributes = $attributes->except(['class', 'id', 'name', 'value', 'checked', 'disabled'])->merge(
    [
        'id' => $id,
        'name' => $name,
        'type' => 'checkbox',
        'value' => $value,
        'checked' => $checked,
        'disabled' => $disabled,
        'class' => implode(' ', array_filter($inputClasses)),
        'aria-invalid' => $error ? 'true' : 'false',
        'aria-describedby' => ($hint || $error) ? $id . '-help' : null,
        'required' => $required,
    ]
);
?>

<div class="{{ implode(' ', array_filter($classes)) }}">
    <label class="ex-checkbox-label" for="{{ $id }}">
        <input {{ $attributes }}>
        <span class="ex-checkbox-box" aria-hidden="true">
            @if($switch)
                <span class="ex-switch-thumb"></span>
            @else
                <svg class="ex-checkbox-check" aria-hidden="true"><use href="#icon-check"/></svg>
            @endif
        </span>
        @if($label)
            <span class="ex-checkbox-text">{{ $label }}</span>
        @endif
    </label>

    @if($hint || $error)
        <div id="{{ $id }}-help" class="ex-field__help" @if($error) role="alert" aria-live="assertive" @endif>
            @if($error)
                <span class="ex-field__error">{{ $error }}</span>
            @elseif($hint)
                <span class="ex-field__hint">{{ $hint }}</span>
            @endif
        </div>
    @endif
</div>
