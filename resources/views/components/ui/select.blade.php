@props([
    'label' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'id' => null,
    'name' => null,
    'options' => [],
    'value' => null,
    'placeholder' => 'Select an option',
    'disabled' => false,
    'multiple' => false,
    'searchable' => false,
    'clearable' => false,
    'grouped' => false,
])

<?php
$id = $id ?? $name ?? 'select-' . uniqid();
$classes = [
    'ui-field',
    'ex-field',
    $error ? 'ex-field-error' : '',
    $disabled ? 'ex-field-disabled' : '',
];

$selectClasses = [
    'ui-field__input',
    'ex-select',
    $multiple ? 'ex-select-multiple' : '',
];

$attributes = $attributes->except(['class', 'id', 'name', 'value', 'disabled', 'multiple'])->merge(
    [
        'id' => $id,
        'name' => $name . ($multiple ? '[]' : ''),
        'value' => $value,
        'disabled' => $disabled,
        'multiple' => $multiple,
        'class' => implode(' ', array_filter($selectClasses)),
        'aria-invalid' => $error ? 'true' : 'false',
        'aria-describedby' => ($hint || $error) ? $id . '-help' : null,
        'required' => $required,
    ]
);
?>

<div class="{{ implode(' ', array_filter($classes)) }}">
    @if($label)
        <label class="ui-field__label ex-field__label" for="{{ $id }}">
            {{ $label }}
            @if($required)<span class="ex-field__required" aria-hidden="true">*</span>@endif
        </label>
    @endif

    <div class="ui-field__wrap ex-select-wrap">
        <svg class="ex-select-icon" aria-hidden="true"><use href="#icon-chevron"/></svg>
        <select {{ $attributes }}>
            @if($placeholder && !$required && !$multiple)
                <option value="" disabled {{ is_null($value) || $value === '' ? 'selected' : '' }}>{{ $placeholder }}</option>
            @endif
            
            @if($grouped)
                @foreach($options as $groupLabel => $groupOptions)
                    <optgroup label="{{ $groupLabel }}">
                        @foreach($groupOptions as $optionValue => $optionLabel)
                            <option value="{{ $optionValue }}" {{ is_array($value) ? (in_array($optionValue, (array)$value) ? 'selected' : '') : ($optionValue == $value ? 'selected' : '') }}>
                                {{ $optionLabel }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            @else
                @foreach($options as $optionValue => $optionLabel)
                    <option value="{{ $optionValue }}" {{ is_array($value) ? (in_array($optionValue, (array)$value) ? 'selected' : '') : ($optionValue == $value ? 'selected' : '') }}>
                        {{ $optionLabel }}
                    </option>
                @endforeach
            @endif
        </select>
    </div>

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
