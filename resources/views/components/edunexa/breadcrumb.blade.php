@props([
    'items' => [],
    'separator' => 'chevron-right',
    'size' => 'md',
])

<?php
$sizeClasses = [
    'sm' => 'ex-breadcrumb-sm',
    'md' => 'ex-breadcrumb-md',
    'lg' => 'ex-breadcrumb-lg',
];

$classes = [
    'ex-breadcrumb',
    $sizeClasses[$size] ?? $sizeClasses['md'],
];

$attributes = array_merge(
    $attributes->except(['class'])->toArray(),
    ['class' => implode(' ', array_filter($classes)), 'aria-label' => 'Breadcrumb']
);
?>

<nav {{ $attributes }}>
    <ol class="ex-breadcrumb__list">
        @foreach($items as $index => $item)
            <li class="ex-breadcrumb__item" {{ $loop->last ? 'aria-current="page"' : '' }}>
                @if($loop->last || !isset($item['href']))
                    <span class="ex-breadcrumb__current">{{ $item['label'] }}</span>
                @else
                    <a href="{{ $item['href'] }}" class="ex-breadcrumb__link">{{ $item['label'] }}</a>
                @endif
                
                @if(!$loop->last)
                    <svg class="ex-breadcrumb__separator" aria-hidden="true"><use href="#icon-{{ $separator }}"/></svg>
                @endif
            </li>
        @endforeach
    </ol>
</nav>