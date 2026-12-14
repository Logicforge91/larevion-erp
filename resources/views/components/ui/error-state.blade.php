@props([
    'title' => 'Something went wrong',
    'message' => 'This section could not be loaded. Your other work is unaffected.',
    'retryLabel' => null,
])

<div {{ $attributes->merge(['class' => 'ui-error-state', 'role' => 'alert']) }}>
    <strong>{{ $title }}</strong>
    <p>{{ $message }}</p>
    @if ($retryLabel)
        <button class="ui-button ui-button--outline" type="button" data-cc-retry>{{ $retryLabel }}</button>
    @elseif ($slot->isNotEmpty())
        {{ $slot }}
    @endif
</div>
