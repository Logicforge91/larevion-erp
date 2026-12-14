@props([
    'items' => [],
    'emptyMessage' => 'No items',
    'emptyIcon' => 'inbox',
])

<?php
$attributes = $attributes->except(['class'])->merge(['class' => 'ex-list']);
?>

<div {{ $attributes }}>
    @if(count($items) > 0)
        @foreach($items as $item)
            @if(is_string($item))
                {{ $item }}
            @else
                @php
                    $icon = $item['icon'] ?? 'info';
                    $title = $item['title'] ?? '';
                    $description = $item['description'] ?? '';
                    $meta = $item['meta'] ?? '';
                    $tone = $item['tone'] ?? 'blue';
                    $status = $item['status'] ?? null;
                    $detailId = $item['detailId'] ?? null;
                @endphp
                <div class="ex-list-row" style="--ex-tone: {{ $tone }}">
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
                </div>
            @endif
        @endforeach
    @else
        <div class="ex-empty" role="status">
            <span class="ex-empty__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $emptyIcon }}"/></svg></span>
            <strong>{{ $emptyMessage }}</strong>
        </div>
    @endif
</div>