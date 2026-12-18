@props([
    'id',
    'title',
    'eyebrow' => null,
])

{{-- Right-hand drawer for contextual help and detail panels.
     Opened via [data-cc-drawer-open="<id>"]; behaviour in edunexa.js. --}}
<div class="ui-drawer-backdrop" data-cc-drawer-backdrop="{{ $id }}" hidden></div>
<aside
    {{ $attributes->merge(['class' => 'ui-drawer', 'role' => 'dialog', 'aria-modal' => 'true', 'aria-hidden' => 'true', 'inert' => true, 'aria-labelledby' => $id.'-title']) }}
    id="{{ $id }}"
    data-cc-drawer
    hidden
>
    <div class="ui-drawer__head">
        <div>
            @if ($eyebrow)<span class="ui-page-header__eyebrow">{{ $eyebrow }}</span>@endif
            <h2 id="{{ $id }}-title">{{ $title }}</h2>
        </div>
        <button type="button" class="ui-drawer__close" data-cc-drawer-close="{{ $id }}" aria-label="Close panel">
            <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-close"/></svg>
        </button>
    </div>
    <div class="ui-drawer__body">
        {{ $slot }}
    </div>
</aside>
