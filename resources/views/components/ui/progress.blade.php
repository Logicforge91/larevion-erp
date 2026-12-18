@props([
    'value' => null,
    'label' => 'Progress',
    'message' => null,
    'status' => null,
    'showValue' => true,
    'indeterminate' => false,
    'size' => 'md',
    'variant' => 'primary',
])

@php
    $hasValue = ! $indeterminate && is_numeric($value);
    $percentage = $hasValue ? max(0, min(100, (float) $value)) : null;
    $displayValue = $percentage === null ? null : rtrim(rtrim(number_format($percentage, 1, '.', ''), '0'), '.').'%';
    $classes = trim("ui-progress ui-progress--{$size} ui-progress--{$variant} ".($percentage === null ? 'ui-progress--indeterminate' : ''));
@endphp

<div {{ $attributes->merge(['class' => $classes, 'data-ui-progress' => 'true']) }}>
    <div class="ui-progress__header">
        <span class="ui-progress__label" data-ui-progress-label>{{ $label }}</span>
        @if ($status)
            <span class="ui-progress__status" data-ui-progress-value>{{ $status }}</span>
        @elseif ($showValue && $displayValue !== null)
            <span class="ui-progress__value" data-ui-progress-value>{{ $displayValue }}</span>
        @endif
    </div>
    <div
        class="ui-progress__track"
        role="progressbar"
        aria-label="{{ $label }}"
        aria-valuemin="0"
        aria-valuemax="100"
        @if ($percentage !== null) aria-valuenow="{{ $percentage }}" @else aria-valuetext="In progress" @endif
    >
        <span class="ui-progress__fill" data-ui-progress-fill @if ($percentage !== null) style="width: {{ $percentage }}%;" @endif></span>
    </div>
    @if ($message)<p class="ui-progress__message" data-ui-progress-message>{{ $message }}</p>@endif
</div>
