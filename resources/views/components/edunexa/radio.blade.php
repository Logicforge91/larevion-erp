@props([
    'label' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'id' => null,
    'name' => null,
    'value' => null,
    'checked' => false,
    'disabled' => false,
    'inline' => false,
    'size' => 'md',
])

<?php
$id = $id ?? $name . '-' . $value ?? 'radio-' . uniqid();
$classes = [
    'ex-field',
    $inline ? 'ex-field-inline' : '',
    $error ? 'ex-field-error' : '',
    $disabled ? 'ex-field-disabled' : '',
];

$inputClasses = [
    'ex-radio-input',
    "ex-radio-{$size}",
];

$attributes = array_merge(
    $attributes->except(['class', 'id', 'name', 'value', 'checked', 'disabled'])->toArray(),
    [
        'id' => $id,
        'name' => $name,
        'type' => 'radio',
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
    <label class="ex-radio-label" for="{{ $id }}">
        <input {{ $attributes }}>
        <span class="ex-radio-box" aria-hidden="true"><span class="ex-radio-dot"></span></span>
        @if($label)
            <span class="ex-radio-text">{{ $label }}</span>
        @endif
    </label>

    @if($hint || $error)
        <div id="{{ $id }}-help" class="ex-field__help" role="alert">
            @if($error)
                <span class="ex-field__error">{{ $error }}</span>
            @elseif($hint)
                <span class="ex-field__hint">{{ $hint }}</span>
            @endif
        </div>
    @endif
</div>