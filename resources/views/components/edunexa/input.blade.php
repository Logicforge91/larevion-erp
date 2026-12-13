@props([
    'label' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'id' => null,
    'name' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'disabled' => false,
    'readonly' => false,
    'autocomplete' => null,
    'icon' => null,
    'iconPosition' => 'left',
    'addonBefore' => null,
    'addonAfter' => null,
    'rows' => 4,
    'maxlength' => null,
    'minlength' => null,
    'pattern' => null,
    'step' => null,
    'min' => null,
    'max' => null,
])

<?php
$id = $id ?? $name ?? 'field-' . uniqid();
$classes = [
    'ex-field',
    $error ? 'ex-field-error' : '',
    $disabled ? 'ex-field-disabled' : '',
    $readonly ? 'ex-field-readonly' : '',
];

$inputClasses = [
    'ex-input',
    $icon ? 'ex-input-with-icon' : '',
    $iconPosition === 'right' ? 'ex-input-icon-right' : '',
    $addonBefore ? 'ex-input-addon-before' : '',
    $addonAfter ? 'ex-input-addon-after' : '',
];

$attributes = array_merge(
    $attributes->except(['class', 'id', 'name', 'type', 'value', 'placeholder', 'disabled', 'readonly', 'autocomplete', 'rows', 'maxlength', 'minlength', 'pattern', 'step', 'min', 'max'])->toArray(),
    [
        'id' => $id,
        'name' => $name,
        'type' => $type,
        'value' => $value,
        'placeholder' => $placeholder,
        'disabled' => $disabled,
        'readonly' => $readonly,
        'autocomplete' => $autocomplete,
        'maxlength' => $maxlength,
        'minlength' => $minlength,
        'pattern' => $pattern,
        'step' => $step,
        'min' => $min,
        'max' => $max,
        'class' => implode(' ', array_filter($inputClasses)),
        'aria-invalid' => $error ? 'true' : 'false',
        'aria-describedby' => ($hint || $error) ? $id . '-help' : null,
        'required' => $required,
    ]
);
?>

<div class="{{ implode(' ', array_filter($classes)) }}">
    @if($label)
        <label class="ex-field__label" for="{{ $id }}">
            {{ $label }}
            @if($required)<span class="ex-field__required" aria-hidden="true">*</span>@endif
        </label>
    @endif

    @if($addonBefore || $icon)
        <div class="ex-input-wrap">
            @if($addonBefore)
                <span class="ex-input-addon ex-input-addon-before">{{ $addonBefore }}</span>
            @endif
            @if($icon && $iconPosition === 'left')
                <svg class="ex-input-icon ex-input-icon-left" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>
            @endif
            @if($type === 'textarea')
                <textarea {{ $attributes->merge(['rows' => $rows]) }}></textarea>
            @else
                <input {{ $attributes }}>
            @endif
            @if($icon && $iconPosition === 'right')
                <svg class="ex-input-icon ex-input-icon-right" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>
            @endif
            @if($addonAfter)
                <span class="ex-input-addon ex-input-addon-after">{{ $addonAfter }}</span>
            @endif
        </div>
    @else
        @if($type === 'textarea')
            <textarea {{ $attributes->merge(['rows' => $rows]) }}></textarea>
        @else
            <input {{ $attributes }}>
        @endif
    @endif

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