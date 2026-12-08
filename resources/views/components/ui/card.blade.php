@props([
    'title' => null,
    'subtitle' => null,
    'variant' => 'default',
])

<section {{ $attributes->merge(['class' => "ui-card ui-card--{$variant}"]) }}>
    @if($title || $subtitle)
        <div class="ui-card__header">
            <div>
                @if($title)<h3>{{ $title }}</h3>@endif
                @if($subtitle)<p>{{ $subtitle }}</p>@endif
            </div>
            @isset($actions)<div class="ui-card__actions">{{ $actions }}</div>@endisset
        </div>
    @endif
    {{ $slot }}
</section>
