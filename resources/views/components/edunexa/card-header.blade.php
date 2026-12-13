@props([
    'title' => null,
    'subtitle' => null,
    'action' => null,
    'actionLabel' => null,
    'actionHref' => null,
    'actionIcon' => 'chevron-right',
    'border' => true,
])

<?php
$classes = [
    'ex-card__head',
    !$border ? 'ex-card__head-no-border' : '',
];

$attributes = array_merge(
    $attributes->except(['class'])->toArray(),
    ['class' => implode(' ', array_filter($classes))]
);
?>

<div {{ $attributes }}>
    <div class="ex-card__head-main">
        @if($title)
            <h3 class="ex-card__title">{{ $title }}</h3>
        @endif
        @if($subtitle)
            <p class="ex-card__subtitle">{{ $subtitle }}</p>
        @endif
    </div>
    @if($action)
        <a class="ex-section__link" href="{{ $actionHref ?? $action }}">
            {{ $actionLabel ?? 'View all' }}
            <svg class="icon" aria-hidden="true"><use href="#icon-{{ $actionIcon }}"/></svg>
        </a>
    @endif
</div>