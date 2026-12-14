@props([
    'actions' => [],
    'countLabel' => ':count selected',
])

{{-- Bulk-operation bar for tables with row checkboxes.
     Shown by edunexa.js when a selection exists inside the nearest
     [data-cc-bulk-scope]; every action requires explicit confirmation
     (window.LarevionUI.confirm) and then dispatches a cancelable
     `cc:bulk-action` CustomEvent with {action, ids, label} for the
     owning module to handle — no endpoint is assumed here. --}}
<div {{ $attributes->merge(['class' => 'ui-bulk-bar']) }} data-cc-bulk-bar hidden>
    <span class="ui-bulk-bar__count" data-cc-bulk-count aria-live="polite"></span>
    <div class="ui-bulk-bar__actions">
        @foreach ($actions as $action)
            <button
                class="ui-button ui-button--{{ $action['variant'] ?? 'secondary' }} ui-button--sm"
                type="button"
                data-cc-bulk-action="{{ $action['key'] ?? $loop->index }}"
                data-cc-bulk-label="{{ $action['label'] ?? 'Action' }}"
            >{{ $action['label'] ?? 'Action' }}</button>
        @endforeach
        {{ $slot }}
    </div>
</div>
