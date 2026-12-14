@props([
    'items' => [],
])

@php
    // Canonical breadcrumbs. Accepts the historic label => url map
    // (former ui.bootstrap-breadcrumbs) and list-of-arrays items
    // (['label' => ..., 'href' => ...]) from the former edunexa.breadcrumb.
    $normalized = [];
    foreach ($items as $key => $item) {
        if (is_array($item)) {
            $normalized[] = ['label' => $item['label'] ?? '', 'href' => $item['href'] ?? null];
        } else {
            $normalized[] = ['label' => $key, 'href' => $item ?: null];
        }
    }
@endphp

<nav {{ $attributes->merge(['class' => 'ui-breadcrumb', 'aria-label' => 'Breadcrumb']) }}>
    <ol>
        @foreach ($normalized as $item)
            <li>
                @if ($loop->last)
                    <span aria-current="page">{{ $item['label'] }}</span>
                @elseif ($item['href'])
                    <a href="{{ $item['href'] }}">{{ $item['label'] }}</a>
                @else
                    <span>{{ $item['label'] }}</span>
                @endif
                @unless ($loop->last)
                    <svg class="ui-breadcrumb__sep" aria-hidden="true"><use href="#icon-chevron-right"/></svg>
                @endunless
            </li>
        @endforeach
    </ol>
</nav>
