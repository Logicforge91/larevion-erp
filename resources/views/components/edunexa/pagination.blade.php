@props([
    'paginator' => null,
    'currentPage' => 1,
    'lastPage' => 1,
    'perPage' => 15,
    'total' => 0,
    'range' => 3,
    'showFirstLast' => true,
    'showRecords' => true,
])

<?php
if ($paginator) {
    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
    $perPage = $paginator->perPage();
    $total = $paginator->total();
    $from = $paginator->firstItem();
    $to = $paginator->lastItem();
    $url = $paginator->url(1);
} else {
    $from = ($currentPage - 1) * $perPage + 1;
    $to = min($currentPage * $perPage, $total);
}

$classes = ['ex-pagination'];

$attributes = array_merge(
    $attributes->except(['class'])->toArray(),
    ['class' => implode(' ', array_filter($classes)), 'role' => 'navigation', 'aria-label' => 'Pagination']
);

$start = max(1, $currentPage - $range);
$end = min($lastPage, $currentPage + $range);
?>

<nav {{ $attributes }}>
    @if($showRecords && $total > 0)
        <div class="ex-pagination__info" aria-live="polite">
            Showing {{ number_format($from) }} to {{ number_format($to) }} of {{ number_format($total) }} results
        </div>
    @endif
    
    @if($lastPage > 1)
        <div class="ex-pagination__controls">
            @if($showFirstLast)
                <a href="{{ $paginator ? $paginator->url(1) : '?page=1' }}" class="ex-pagination__btn ex-pagination__btn-first" {{ $currentPage <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' }} aria-label="First page">
                    <svg class="icon" aria-hidden="true"><use href="#icon-chevron-left"/></svg>
                    <svg class="icon" aria-hidden="true"><use href="#icon-chevron-left"/></svg>
                </a>
            @endif
            
            <a href="{{ $paginator ? $paginator->previousPageUrl() : '?page=' . max(1, $currentPage - 1) }}" class="ex-pagination__btn ex-pagination__btn-prev" {{ $currentPage <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' }} aria-label="Previous page">
                <svg class="icon" aria-hidden="true"><use href="#icon-chevron-left"/></svg>
            </a>
            
            @if($start > 1)
                <a href="{{ $paginator ? $paginator->url(1) : '?page=1' }}" class="ex-pagination__btn">1</a>
                @if($start > 2)
                    <span class="ex-pagination__ellipsis" aria-hidden="true">…</span>
                @endif
            @endif
            
            @for($i = $start; $i <= $end; $i++)
                <a href="{{ $paginator ? $paginator->url($i) : '?page=' . $i }}" class="ex-pagination__btn {{ $i === $currentPage ? 'is-current' : '' }}" {{ $i === $currentPage ? 'aria-current="page"' : '' }}>
                    {{ $i }}
                </a>
            @endfor
            
            @if($end < $lastPage)
                @if($end < $lastPage - 1)
                    <span class="ex-pagination__ellipsis" aria-hidden="true">…</span>
                @endif
                <a href="{{ $paginator ? $paginator->url($lastPage) : '?page=' . $lastPage }}" class="ex-pagination__btn">{{ $lastPage }}</a>
            @endif
            
            <a href="{{ $paginator ? $paginator->nextPageUrl() : '?page=' . min($lastPage, $currentPage + 1) }}" class="ex-pagination__btn ex-pagination__btn-next" {{ $currentPage >= $lastPage ? 'aria-disabled="true" tabindex="-1"' : '' }} aria-label="Next page">
                <svg class="icon" aria-hidden="true"><use href="#icon-chevron-right"/></svg>
            </a>
            
            @if($showFirstLast)
                <a href="{{ $paginator ? $paginator->url($lastPage) : '?page=' . $lastPage }}" class="ex-pagination__btn ex-pagination__btn-last" {{ $currentPage >= $lastPage ? 'aria-disabled="true" tabindex="-1"' : '' }} aria-label="Last page">
                    <svg class="icon" aria-hidden="true"><use href="#icon-chevron-right"/></svg>
                    <svg class="icon" aria-hidden="true"><use href="#icon-chevron-right"/></svg>
                </a>
            @endif
        </div>
    @endif
</nav>