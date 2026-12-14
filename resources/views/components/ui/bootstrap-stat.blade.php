@props(['label', 'value', 'icon', 'tone' => 'primary'])

<div {{ $attributes->class(['col']) }}>
    <article class="card h-100 shadow-sm">
        <div class="card-body d-flex align-items-start gap-3">
            <i class="bi bi-{{ $icon }} rounded-3 px-2 py-1 bg-{{ $tone }}-subtle text-{{ $tone }}-emphasis fs-5" aria-hidden="true"></i>
            <div>
                <p class="mb-1 small text-body-secondary">{{ $label }}</p>
                <p class="mb-0 fs-4 fw-semibold text-break">{{ $value }}</p>
            </div>
        </div>
    </article>
</div>
