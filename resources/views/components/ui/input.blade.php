@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
    'help' => null,
    'hint' => null,
    'error' => null,
    'value' => null,
    'required' => false,
    'icon' => null,
    'iconPosition' => 'left',
    'rows' => 4,
])

@php
    // Canonical form field. Absorbs the former edunexa.input API (hint,
    // required marker, icon, textarea) while keeping the ui-field markup
    // and attribute pass-through existing forms rely on.
    $fieldId = $attributes->get('id') ?: ($name ?: 'field-'.uniqid());
    $helpText = $help ?? $hint;
    $wrapClass = $icon ? ' has-icon-'.$iconPosition : '';
@endphp

<div class="ui-field {{ $error ? 'has-error' : '' }}">
    @if ($label)
        <label class="ui-field__label" for="{{ $fieldId }}">
            {{ $label }}@if ($required)<span class="ui-field__required" aria-hidden="true">*</span>@endif
        </label>
    @endif
    <div class="ui-field__wrap{{ $wrapClass }}">
        @if ($icon && $iconPosition === 'left')
            <svg class="ui-field__icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>
        @endif
        @if ($type === 'textarea')
            <textarea
                id="{{ $fieldId }}"
                name="{{ $name }}"
                rows="{{ $rows }}"
                {{ $attributes->except(['id', 'class'])->merge(['class' => 'ui-field__input', 'aria-invalid' => $error ? 'true' : null, 'aria-describedby' => ($error || $helpText) ? $fieldId.'-help' : null]) }}
                @required($required)
            >{{ $value }}</textarea>
        @else
            <input
                id="{{ $fieldId }}"
                name="{{ $name }}"
                type="{{ $type }}"
                value="{{ $value }}"
                {{ $attributes->except(['id', 'class'])->merge(['class' => 'ui-field__input', 'aria-invalid' => $error ? 'true' : null, 'aria-describedby' => ($error || $helpText) ? $fieldId.'-help' : null]) }}
                @required($required)
            >
        @endif
        @if ($icon && $iconPosition === 'right')
            <svg class="ui-field__icon ui-field__icon--right" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>
        @endif
    </div>
    @if ($error)
        <span class="ui-field__message" id="{{ $fieldId }}-help" role="alert">{{ $error }}</span>
    @elseif ($helpText)
        <span class="ui-field__message" id="{{ $fieldId }}-help">{{ $helpText }}</span>
    @endif
</div>
