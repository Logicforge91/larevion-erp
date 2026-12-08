@props(['status' => 'neutral'])

<span {{ $attributes->merge(['class' => "ui-badge ui-badge--{$status}"]) }}>
    <span class="ui-badge__dot" aria-hidden="true"></span>
    {{ $slot }}
</span>
