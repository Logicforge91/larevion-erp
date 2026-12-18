@props([
    'icon' => 'inbox',
    'title' => 'No data',
    'description' => 'There is nothing to display at the moment.',
    'action' => null,
    'actionLabel' => 'Get started',
    'actionHref' => null,
])

<div {{ $attributes->merge(['class' => 'ui-state ui-state--empty ui-empty-state', 'role' => 'status', 'aria-live' => 'polite', 'data-ui-state' => 'empty']) }}>
    <span class="ui-empty-state__icon" aria-hidden="true"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg></span>
    <strong>{{ $title }}</strong>
    @if ($description)<p>{{ $description }}</p>@endif
    @if ($actionHref)
        <span class="ui-empty-state__action">
            <x-ui.button variant="primary" :href="$actionHref">{{ $actionLabel }}</x-ui.button>
        </span>
    @elseif ($slot->isNotEmpty())
        <span class="ui-empty-state__action">{{ $slot }}</span>
    @endif
</div>
