@props([
    'icon' => 'grid',
    'label' => 'Module',
    'description' => null,
    'accent' => '#174B80',
    'primary' => false,
    'href' => '#',
    'badge' => null,
])

<?php
$classes = [
    'ex-module',
    $primary ? 'ex-module-primary' : '',
];

$attributes = array_merge(
    $attributes->except(['class', 'style'])->toArray(),
    ['class' => implode(' ', array_filter($classes)), 'href' => $href, 'style' => '--ex-accent: ' . $accent . ($attributes->has('style') ? '; ' . $attributes->get('style') : '')]
);
?>

<a {{ $attributes }}>
    <span class="ex-module__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg></span>
    <span class="ex-module__copy">
        <strong>{{ $label }}</strong>
        @if($description)
            <span>{{ $description }}</span>
        @else
            <span>Open this module</span>
        @endif
    </span>
    @if($badge)
        <span class="ex-badge ex-badge-warning ex-badge-sm">{{ $badge }}</span>
    @elseif($primary)
        <span class="ex-badge ex-badge-primary ex-badge-sm">Primary</span>
    @endif
    <span class="ex-module__arrow"><svg class="icon" aria-hidden="true"><use href="#icon-chevron-right"/></svg></span>
</a>