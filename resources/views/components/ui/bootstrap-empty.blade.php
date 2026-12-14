@props(['title', 'description', 'icon' => 'inbox'])

<div {{ $attributes->class(['rounded border bg-body-tertiary p-4 text-center']) }}>
    <i class="bi bi-{{ $icon }} text-body-secondary fs-3" aria-hidden="true"></i>
    <p class="fw-semibold mb-1">{{ $title }}</p>
    <p class="small text-body-secondary mb-0">{{ $description }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
