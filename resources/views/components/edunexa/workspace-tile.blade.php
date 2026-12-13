@props([
    'icon' => 'grid',
    'label' => 'Workspace',
    'accent' => '#174B80',
    'current' => false,
    'locked' => false,
    'href' => '#',
    'tagline' => null,
])

<?php
$classes = [
    'ex-workspace-tile',
    $current ? 'is-current' : '',
    $locked ? 'is-locked' : '',
];

$attributes = array_merge(
    $attributes->except(['class', 'style', 'href'])->toArray(),
    [
        'class' => implode(' ', array_filter($classes)),
        'href' => $href,
        'style' => '--ex-accent: ' . $accent . ($attributes->has('style') ? '; ' . $attributes->get('style') : ''),
        'aria-current' => $current ? 'page' : null,
        'title' => $locked ? 'Sign in as ' . $label : null,
    ]
);
?>

<a {{ $attributes }}>
    <span class="ex-workspace-tile__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg></span>
    <span>{{ $label }}</span>
    @if($current)
        <span class="ex-status ex-status--green">Current</span>
    @endif
</a>