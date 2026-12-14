@props([
    'items' => [],
    'emptyMessage' => 'No activity yet',
    'emptyIcon' => 'inbox',
])

@php
    // Canonical activity timeline. Items accept the dashboard list shape:
    // icon/title/description|copy/meta|time/tone/detailId/status.
    $toneMap = [
        'blue' => 'var(--ui-primary)', 'teal' => 'var(--ui-teal)',
        'green' => 'var(--ui-green)', 'orange' => 'var(--ui-orange)',
        'amber' => 'var(--ui-orange)', 'purple' => 'var(--ui-purple)',
        'red' => 'var(--ui-red)', 'cyan' => '#0E7490', 'pink' => '#BE3455',
    ];
@endphp

@if (count($items) > 0)
    <ol {{ $attributes->merge(['class' => 'ui-timeline']) }}>
        @foreach ($items as $item)
            @if (is_string($item))
                <li class="ui-timeline__item">{{ $item }}</li>
            @else
                @php
                    $tone = $item['tone'] ?? 'blue';
                    $meta = $item['meta'] ?? $item['time'] ?? '';
                    $description = $item['description'] ?? $item['copy'] ?? '';
                @endphp
                <li class="ui-timeline__item" style="--ex-tone: {{ $toneMap[$tone] ?? $toneMap['blue'] }}">
                    <span class="ui-timeline__icon" aria-hidden="true">
                        <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $item['icon'] ?? 'info' }}"/></svg>
                    </span>
                    <span class="ui-timeline__copy">
                        <strong>{{ $item['title'] ?? '' }}</strong>
                        @if ($description)<p>{{ $description }}</p>@endif
                        @if (! empty($item['status']))
                            <x-ui.badge :status="$item['status']['tone'] ?? 'neutral'">{{ $item['status']['label'] ?? '' }}</x-ui.badge>
                        @endif
                    </span>
                    @if ($meta)<span class="ui-timeline__meta">{{ $meta }}</span>@endif
                    @if (! empty($item['detailId']))
                        <button class="ex-icon-btn" type="button" data-rd-detail="{{ $item['detailId'] }}" aria-label="Details for {{ $item['title'] ?? '' }}" style="width:32px;height:32px">
                            <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-info"/></svg>
                        </button>
                    @endif
                </li>
            @endif
        @endforeach
    </ol>
@else
    <x-ui.empty-state :icon="$emptyIcon" :title="$emptyMessage" description="" />
@endif
