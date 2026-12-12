@props(['metrics' => [], 'label' => 'Dashboard summary'])
<section class="portal-stat-grid rd-metrics" aria-label="{{ $label }}">
    @foreach ($metrics as $metric)
        @if (! empty($metric['detailId']))
            <button type="button" class="portal-stat-card rd-metric-card" data-rd-detail="{{ $metric['detailId'] }}" aria-haspopup="dialog">
                <span class="portal-stat-icon portal-stat-icon--{{ $metric['tone'] }}"><svg class="icon icon-sm"><use href="#icon-{{ $metric['icon'] }}" /></svg></span>
                <span><strong>{{ $metric['value'] }}</strong><b>{{ $metric['label'] }}</b><small>{{ $metric['hint'] }}</small></span>
                <svg class="icon icon-sm rd-metric-card__arrow"><use href="#icon-chevron-right" /></svg>
            </button>
        @else
            <article class="portal-stat-card">
                <span class="portal-stat-icon portal-stat-icon--{{ $metric['tone'] }}"><svg class="icon icon-sm"><use href="#icon-{{ $metric['icon'] }}" /></svg></span>
                <span><strong>{{ $metric['value'] }}</strong><b>{{ $metric['label'] }}</b><small>{{ $metric['hint'] }}</small></span>
            </article>
        @endif
    @endforeach
</section>
