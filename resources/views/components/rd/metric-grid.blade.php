@props(['metrics' => [], 'label' => 'Summary'])
<section class="metrics school-admin-metrics" aria-label="{{ $label }}">
    @foreach ($metrics as $metric)
        <div class="metric" @if (! empty($metric['detailId'])) role="button" tabindex="0" data-rd-detail="{{ $metric['detailId'] }}" aria-haspopup="dialog" @endif>
            <div class="metric-icon {{ $metric['tone'] ?? 'blue' }}"><svg class="icon"><use href="#icon-{{ $metric['icon'] ?? 'grid' }}" /></svg></div>
            <div class="metric-copy"><strong>{{ $metric['value'] ?? '—' }}</strong><span>{{ $metric['label'] ?? '' }}</span></div>
        </div>
    @endforeach
</section>
