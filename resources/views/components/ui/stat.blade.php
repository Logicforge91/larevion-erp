@props([
    'label',
    'value',
    'icon' => 'grid',
    'tone' => 'primary',
    'hint' => null,
])

@php
    // Canonical KPI/stat card; replaces ui.bootstrap-stat.
    $toneMap = [
        'primary' => 'var(--ui-primary)', 'success' => 'var(--ui-green)',
        'warning' => 'var(--ui-orange)', 'danger' => 'var(--ui-red)',
        'blue' => 'var(--ui-primary)', 'teal' => 'var(--ui-teal)',
        'green' => 'var(--ui-green)', 'orange' => 'var(--ui-orange)',
        'amber' => 'var(--ui-orange)', 'purple' => 'var(--ui-purple)',
        'red' => 'var(--ui-red)', 'cyan' => '#0E7490', 'pink' => '#BE3455',
        'secondary' => 'var(--ui-ink-soft)', 'info' => 'var(--ui-primary)',
    ];
    $toneColor = $toneMap[$tone] ?? $toneMap['primary'];
@endphp

<article {{ $attributes->merge(['class' => 'ui-stat']) }} style="--ex-tone: {{ $toneColor }}">
    <span class="ui-stat__icon" aria-hidden="true"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg></span>
    <div>
        <p class="ui-stat__label">{{ $label }}</p>
        <p class="ui-stat__value">{{ $value }}</p>
        @if ($hint)<p class="ui-stat__hint">{{ $hint }}</p>@endif
        @if ($slot->isNotEmpty()){{ $slot }}@endif
    </div>
</article>
