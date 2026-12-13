@props([
    'icon' => 'inbox',
    'title' => 'No data',
    'description' => 'There is nothing to display at the moment.',
    'action' => null,
    'actionLabel' => 'Get started',
    'actionHref' => null,
    'size' => 'md',
])

<?php
$sizeClasses = [
    'sm' => 'ex-empty-sm',
    'md' => 'ex-empty-md',
    'lg' => 'ex-empty-lg',
];

$classes = [
    'ex-empty',
    $sizeClasses[$size] ?? $sizeClasses['md'],
];

$attributes = array_merge(
    $attributes->except(['class'])->toArray(),
    ['class' => implode(' ', array_filter($classes))]
);
?>

<div {{ $attributes }}>
    <span class="ex-empty__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg></span>
    <strong>{{ $title }}</strong>
    <span>{{ $description }}</span>
    
    @if($action && $actionHref)
        <x-edunexa.button :variant="'primary'" :href="$actionHref" class="ex-empty__action">
            {{ $actionLabel }}
        </x-edunexa.button>
    @endif
</div>