@props([
    'padding' => 'md',
])

<?php
$paddingClasses = [
    'none' => '',
    'sm' => 'ex-card__body-p-sm',
    'md' => 'ex-card__body-p-md',
    'lg' => 'ex-card__body-p-lg',
    'xl' => 'ex-card__body-p-xl',
];

$classes = [
    'ex-card__body',
    $paddingClasses[$padding] ?? $paddingClasses['md'],
];

$attributes = array_merge(
    $attributes->except(['class'])->toArray(),
    ['class' => implode(' ', array_filter($classes))]
);
?>

<div {{ $attributes }}>
    {{ $slot }}
</div>