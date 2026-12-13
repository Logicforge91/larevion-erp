@props([
    'icon' => 'info',
    'title' => '',
    'description' => '',
    'meta' => '',
    'tone' => 'blue',
    'status' => null,
    'detailId' => null,
    'href' => null,
])

<?php
$tag = $href ? 'a' : 'div';
$attributes = $attributes->merge(['class' => 'ex-list-row', 'href' => $href, 'style' => '--ex-tone: ' . $tone]);?>

<{{ $tag }} {{ $attributes }}>
    <span class="ex-list-row__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg></span>
    <span class="ex-list-row__copy">
        <strong>{{ $title }}</strong>
        @if($description)
            <span>{{ $description }}</span>
        @endif
    </span>
    @if($meta)
        <span class="ex-list-row__meta">{{ $meta }}</span>
    @endif
    @if($status)
        <span class="ex-status ex-status--{{ $status['tone'] ?? 'blue' }}">{{ $status['label'] }}</span>
    @endif
    @if($detailId)
        <button class="ex-icon-btn" type="button" data-rd-detail="{{ $detailId }}" aria-label="Details for {{ $title }}" style="width:32px;height:32px">
            <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-info"/></svg>
        </button>
    @endif
</{{ $tag }}>