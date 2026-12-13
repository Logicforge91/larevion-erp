@props([
    'variant' => 'default',
    'padding' => 'md',
    'hover' => false,
    'border' => true,
    'shadow' => 'sm',
    'rounded' => 'lg',
])

<?php
$variantClasses = [
    'default' => 'ex-card',
    'elevated' => 'ex-card ex-card-elevated',
    'outlined' => 'ex-card ex-card-outlined',
    'filled' => 'ex-card ex-card-filled',
    'ghost' => 'ex-card ex-card-ghost',
];

$paddingClasses = [
    'none' => '',
    'sm' => 'ex-card-p-sm',
    'md' => 'ex-card-p-md',
    'lg' => 'ex-card-p-lg',
    'xl' => 'ex-card-p-xl',
];

$shadowClasses = [
    'none' => 'ex-shadow-none',
    'sm' => 'ex-shadow-sm',
    'md' => 'ex-shadow-md',
    'lg' => 'ex-shadow-lg',
];

$roundedClasses = [
    'none' => 'ex-rounded-none',
    'sm' => 'ex-rounded-sm',
    'md' => 'ex-rounded-md',
    'lg' => 'ex-rounded-lg',
    'xl' => 'ex-rounded-xl',
    'full' => 'ex-rounded-full',
];

$classes = [
    $variantClasses[$variant] ?? $variantClasses['default'],
    $paddingClasses[$padding] ?? $paddingClasses['md'],
    $shadowClasses[$shadow] ?? $shadowClasses['sm'],
    $roundedClasses[$rounded] ?? $roundedClasses['lg'],
    $hover ? 'ex-card-hover' : '',
    !$border ? 'ex-card-no-border' : '',
];

$attributes = array_merge(
    $attributes->except(['class'])->toArray(),
    ['class' => implode(' ', array_filter($classes))]
);
?>

<div {{ $attributes }}>
    {{ $slot }}
</div>