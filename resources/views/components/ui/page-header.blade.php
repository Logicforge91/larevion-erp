@props([
    'title',
    'description' => null,
    'eyebrow' => null,
    'help' => null,
    'id' => null,
])

<div {{ $attributes->merge(['class' => 'ui-page-header']) }}>
    <div class="ui-page-header__main">
        <div>
            @if ($eyebrow)<span class="ui-page-header__eyebrow">{{ $eyebrow }}</span>@endif
            <h1 @if ($id) id="{{ $id }}" @endif>{{ $title }}</h1>
            @if ($description)<p class="ui-page-header__description">{{ $description }}</p>@endif
            @if (isset($meta))<div class="ui-page-header__meta">{{ $meta }}</div>@endif
        </div>
        @if ($help !== null)
            <button
                class="ui-page-header__help"
                type="button"
                data-cc-drawer-open="{{ $attributes->get('id') ? $attributes->get('id').'-help-drawer' : 'ui-help-drawer' }}"
                aria-label="Help for this page"
                title="Help"
            >?</button>
        @endif
    </div>
    @if (isset($actions))
        <div class="ui-page-header__actions">{{ $actions }}</div>
    @endif
</div>

@if ($help !== null)
    <x-ui.drawer
        :id="($attributes->get('id') ? $attributes->get('id').'-help-drawer' : 'ui-help-drawer')"
        :title="'Help — '.$title"
    >
        @if ($help instanceof \Illuminate\View\ComponentSlot)
            {{ $help }}
        @else
            <p>{{ $help }}</p>
        @endif
    </x-ui.drawer>
@endif
