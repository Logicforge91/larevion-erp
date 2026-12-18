@props([
    'label' => 'Loading',
    'rows' => 3,
    'variant' => 'list',
    'message' => null,
    'progress' => null,
    'progressLabel' => 'Loading progress',
    'progressMessage' => null,
    'showProgress' => false,
])

@php($rowCount = max(1, (int) $rows))

<div {{ $attributes->merge(['class' => "ui-state ui-state--loading ui-loading-state ui-loading-state--{$variant}", 'role' => 'status', 'aria-live' => 'polite', 'aria-busy' => 'true', 'aria-label' => $label, 'data-ui-state' => 'loading', 'data-ui-loading-variant' => $variant]) }}>
    <span class="sr-only">{{ $label }}…</span>
    @if ($message)
        <p class="ui-loading-state__message">{{ $message }}</p>
    @endif
    @if ($showProgress || $progress !== null)
        <x-ui.progress
            class="ui-loading-state__progress"
            :value="$progress"
            :label="$progressLabel"
            :message="$progressMessage"
            :indeterminate="$progress === null"
        />
    @endif
    @for ($i = 0; $i < $rowCount; $i++)
        <span class="ui-skeleton" style="height: {{ $i === 0 ? '22px' : '16px' }}; width: {{ [92, 78, 64, 85, 70][$i % 5] }}%" aria-hidden="true"></span>
    @endfor
</div>
