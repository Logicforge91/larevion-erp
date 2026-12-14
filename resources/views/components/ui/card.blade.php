@props([
    'title' => null,
    'subtitle' => null,
    'description' => null,
    'variant' => 'default',
    'padding' => 'md',
    'as' => 'section',
])

@php
    // Canonical card. Supports three header styles in priority order:
    // a `header` named slot (dashboard cards), title/subtitle props, and
    // an `actions` named slot beside either. Content may be the default
    // slot or a `body` named slot.
    $subtitle ??= $description;
    $paddingClass = match ($padding) {
        'none' => ' ui-card--pad-none',
        'sm' => ' ui-card--pad-sm',
        'lg', 'xl' => ' ui-card--pad-lg',
        default => '',
    };
    $rendersHeader = isset($header) || $title || $subtitle || isset($actions);
@endphp

<{{ $as }} {{ $attributes->merge(['class' => "ui-card ui-card--{$variant}{$paddingClass}"]) }}>
    @if ($rendersHeader)
        <div class="ui-card__header">
            @if (isset($header))
                {{ $header }}
            @else
                <div>
                    @if ($title)<h3>{{ $title }}</h3>@endif
                    @if ($subtitle)<p>{{ $subtitle }}</p>@endif
                </div>
            @endif
            @if (isset($actions))<div class="ui-card__actions">{{ $actions }}</div>@endif
        </div>
    @endif
    @if (isset($body)){{ $body }}@endif
    {{ $slot }}
</{{ $as }}>
