@props(['items' => [], 'emptyTitle' => 'No records yet', 'emptyCopy' => 'Live records will appear here.'])
<div class="rd-list">
    @forelse ($items as $item)
        <div class="rd-list-item">
            @if (! empty($item['icon']))<span class="portal-stat-icon portal-stat-icon--{{ $item['tone'] ?? 'blue' }}"><svg class="icon icon-sm"><use href="#icon-{{ $item['icon'] }}" /></svg></span>@endif
            <span>
                <strong>{{ $item['title'] }}</strong>
                @if (! empty($item['copy']))<small>{{ $item['copy'] }}</small>@endif
                @if (! empty($item['meta']))<small>{{ $item['meta'] }}</small>@endif
            </span>
            @if (! empty($item['chip']))<span class="rd-chip">{{ $item['chip'] }}</span>@endif
            @if (! empty($item['detailId']))<button type="button" class="portal-row-button" data-rd-detail="{{ $item['detailId'] }}" aria-haspopup="dialog">View</button>@endif
        </div>
    @empty
        <div class="rd-empty-note"><strong>{{ $emptyTitle }}</strong><span>{{ $emptyCopy }}</span></div>
    @endforelse
</div>
