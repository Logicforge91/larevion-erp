@props(['items'])

<nav aria-label="Breadcrumb">
    <ol class="breadcrumb small mb-3">
        @foreach ($items as $label => $url)
            @if ($loop->last)
                <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
            @elseif ($url)
                <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
            @else
                <li class="breadcrumb-item">{{ $label }}</li>
            @endif
        @endforeach
    </ol>
</nav>
