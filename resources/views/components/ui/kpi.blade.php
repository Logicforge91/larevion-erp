@props([
    'icon' => 'grid',
    'value' => '—',
    'label' => 'Metric',
    'hint' => null,
    'tone' => 'blue',
    'trend' => null,
    'trendLabel' => null,
    'detailId' => null,
    'link' => null,
    'animate' => true,
])

<?php
$toneMap = [
    'blue' => '#174B80',
    'teal' => '#0E827B',
    'green' => '#16794B',
    'orange' => '#9A6700',
    'amber' => '#9A6700',
    'purple' => '#5B4DB8',
    'red' => '#B42318',
    'cyan' => '#0E7490',
    'pink' => '#BE3455',
];

$classes = [
    'ex-kpi',
    $detailId ? 'ex-kpi-has-detail' : '',
    $link ? 'ex-kpi-link' : '',
];

$attributes = $attributes->except(['class', 'style'])->merge(
    ['class' => implode(' ', array_filter($classes)), 'style' => '--ex-tone: ' . ($toneMap[$tone] ?? $toneMap['blue']) . ($attributes->has('style') ? '; ' . $attributes->get('style') : '')]
);

$numeric = null;
$prefix = '';
$suffix = '';
$decimals = 0;

if (is_string($value)) {
    $rawValue = trim($value);
    if (preg_match('/^([^\d\-]*)(-?[\d,]*\.?\d+)([^\d]*)$/', $rawValue, $matches)) {
        $prefix = $matches[1];
        $numeric = str_replace(',', '', $matches[2]);
        $suffix = $matches[3];
        if (str_contains($numeric, '.')) {
            $decimals = strlen(substr(strstr($numeric, '.'), 1));
        }
    }
}
?>

<article {{ $attributes }}>
    <div class="ex-kpi__top">
        <span class="ex-kpi__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg></span>
        @if($detailId)
            <button class="ex-icon-btn" type="button" data-rd-detail="{{ $detailId }}" aria-label="Details for {{ $label }}">
                <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-info"/></svg>
            </button>
        @endif
    </div>
    
    @if($link)
        <a href="{{ $link }}" class="ex-kpi__value-link">
            <div class="ex-kpi__value" aria-hidden="true" @if($numeric !== null && $animate) data-ex-count="{{ $numeric }}" data-ex-prefix="{{ $prefix }}" data-ex-suffix="{{ $suffix }}" data-ex-decimals="{{ $decimals }}" @endif>{{ $value }}</div><span class="sr-only">{{ $value }}</span>
        </a>
    @else
        <div class="ex-kpi__value" aria-hidden="true" @if($numeric !== null && $animate) data-ex-count="{{ $numeric }}" data-ex-prefix="{{ $prefix }}" data-ex-suffix="{{ $suffix }}" data-ex-decimals="{{ $decimals }}" @endif>{{ $value }}</div><span class="sr-only">{{ $value }}</span>
    @endif
    
    <div class="ex-kpi__label">{{ $label }}</div>
    
    @if($hint)
        <div class="ex-kpi__hint">{{ $hint }}</div>
    @endif
    
    @if($trend !== null)
        <div class="ex-kpi__trend ex-kpi__trend--{{ $trend >= 0 ? 'positive' : 'negative' }}">
            <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $trend >= 0 ? 'chevron-up' : 'chevron-down' }}"/></svg>
            <span>{{ abs($trend) }}%</span>
            @if($trendLabel)<span class="ex-kpi__trend-label">{{ $trendLabel }}</span>@endif
        </div>
    @endif
</article>