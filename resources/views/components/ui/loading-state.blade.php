@props([
    'label' => 'Loading',
    'rows' => 3,
])

<div {{ $attributes->merge(['class' => 'ui-loading-state', 'role' => 'status', 'aria-label' => $label]) }}>
    <span class="sr-only">{{ $label }}…</span>
    @for ($i = 0; $i < $rows; $i++)
        <span class="ui-skeleton" style="height: {{ $i === 0 ? '22px' : '16px' }}; width: {{ [92, 78, 64, 85, 70][$i % 5] }}%" aria-hidden="true"></span>
    @endfor
</div>
