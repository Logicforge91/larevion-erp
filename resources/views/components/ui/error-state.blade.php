@props([
    'title' => 'Something went wrong',
    'message' => 'This section could not be loaded. Your other work is unaffected.',
    'retryLabel' => 'Try again',
    'retryLoadingLabel' => 'Retrying…',
    'retryMode' => 'reload',
    'retryUrl' => null,
    'retryTarget' => null,
])

<div {{ $attributes->merge(['class' => 'ui-state ui-state--error ui-error-state', 'role' => 'alert', 'aria-live' => 'assertive', 'data-ui-state' => 'error']) }}>
    <span class="ui-error-state__icon" aria-hidden="true"><svg class="icon"><use href="#icon-alert-circle"/></svg></span>
    <strong>{{ $title }}</strong>
    <p>{{ $message }}</p>
    @if ($retryLabel)
        <button
            class="ui-button ui-button--outline ui-button--sm"
            type="button"
            data-ui-retry
            data-cc-retry
            data-ui-retry-label="{{ $retryLabel }}"
            data-ui-retry-loading-label="{{ $retryLoadingLabel }}"
            data-ui-retry-mode="{{ $retryMode }}"
            @if ($retryUrl) data-ui-retry-url="{{ $retryUrl }}" @endif
            @if ($retryTarget) data-ui-retry-target="{{ $retryTarget }}" @endif
        >{{ $retryLabel }}</button>
    @elseif ($slot->isNotEmpty())
        {{ $slot }}
    @endif
</div>
