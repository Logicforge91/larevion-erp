@props([
    'src' => null,
    'alt' => null,
    'name' => null,
    'size' => 'md',
    'shape' => 'circle',
    'status' => null,
    'statusPosition' => 'bottom-right',
])

<?php
$sizeClasses = [
    'xs' => 'ex-avatar-xs',
    'sm' => 'ex-avatar-sm',
    'md' => 'ex-avatar-md',
    'lg' => 'ex-avatar-lg',
    'xl' => 'ex-avatar-xl',
    'xxl' => 'ex-avatar-xxl',
];

$shapeClasses = [
    'circle' => 'ex-avatar-circle',
    'square' => 'ex-avatar-square',
    'rounded' => 'ex-avatar-rounded',
];

$statusClasses = [
    'online' => 'ex-avatar-status-online',
    'offline' => 'ex-avatar-status-offline',
    'busy' => 'ex-avatar-status-busy',
    'away' => 'ex-avatar-status-away',
];

$positionClasses = [
    'top-right' => 'ex-avatar-status-top-right',
    'top-left' => 'ex-avatar-status-top-left',
    'bottom-right' => 'ex-avatar-status-bottom-right',
    'bottom-left' => 'ex-avatar-status-bottom-left',
];

$classes = [
    'ex-avatar',
    $sizeClasses[$size] ?? $sizeClasses['md'],
    $shapeClasses[$shape] ?? $shapeClasses['circle'],
];

$attributes = array_merge(
    $attributes->except(['class'])->toArray(),
    ['class' => implode(' ', array_filter($classes))]
);

$initials = '';
if ($name) {
    $parts = explode(' ', trim($name));
    $initials = strtoupper(($parts[0][0] ?? '') . ($parts[1][0] ?? ''));
}
?>

<div {{ $attributes }}>
    @if($src)
        <img src="{{ $src }}" alt="{{ $alt ?? $name ?? 'Avatar' }}" class="ex-avatar-img" loading="lazy">
    @else
        <span class="ex-avatar-fallback" aria-hidden="true">{{ $initials }}</span>
    @endif
    
    @if($status)
        <span class="ex-avatar-status {{ $statusClasses[$status] ?? '' }} {{ $positionClasses[$statusPosition] ?? '' }}" aria-label="{{ ucfirst($status) }}"></span>
    @endif
</div>