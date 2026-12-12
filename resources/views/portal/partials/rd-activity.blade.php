@props(['activity' => [], 'title' => 'Recent activity', 'eyebrow' => 'Latest updates', 'emptyTitle' => 'No activity recorded', 'emptyCopy' => 'Live updates will appear here.'])
<div class="portal-activity-list rd-activity">
    @forelse ($activity as $item)
        <div class="portal-activity-item rd-activity-item">
            <span class="portal-activity-icon portal-stat-icon--{{ $item['tone'] ?? 'blue' }}"><svg class="icon icon-sm"><use href="#icon-{{ $item['icon'] ?? 'bell' }}" /></svg></span>
            <span><strong>{{ $item['title'] }}</strong><small>{{ $item['copy'] ?? ($item['description'] ?? '') }}</small><em>{{ $item['time'] ?? '' }}</em></span>
            @if (! empty($item['detailId']))
                <button type="button" class="portal-row-button rd-activity-item__button" data-rd-detail="{{ $item['detailId'] }}" aria-haspopup="dialog">View</button>
            @endif
        </div>
    @empty
        <div class="portal-empty-state"><strong>{{ $emptyTitle }}</strong><span>{{ $emptyCopy }}</span></div>
    @endforelse
</div>
