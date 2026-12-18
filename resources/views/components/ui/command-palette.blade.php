@props([
    'placeholder' => 'Search users, schools, modules, settings, and actions…',
])

{{-- Command palette (Calm Command Center shell layer).
     Items are harvested client-side from the permission-filtered sidebar
     navigation, the top-bar quick actions and live permission-scoped
     records — the sidebar remains the source of truth for allowed
     destinations. ⌘K/Ctrl+K opens it (edunexa.js); recently used
     destinations are kept in localStorage (cc-recents). --}}
<div class="ui-command-palette" data-cc-palette data-cc-palette-search-url="{{ route('global.search', [], false) }}" aria-hidden="true" inert hidden>
    <div class="ui-command-palette__backdrop" data-cc-palette-close></div>
    <div
        class="ui-command-palette__panel"
        role="dialog"
        aria-modal="true"
        aria-label="Command palette"
    >
        <div class="ui-command-palette__input-row">
            <svg class="icon" aria-hidden="true"><use href="#icon-search"/></svg>
            <input
                class="ui-command-palette__input"
                type="text"
                data-cc-palette-input
                placeholder="{{ $placeholder }}"
                role="combobox"
                aria-expanded="true"
                aria-controls="cc-palette-list"
                aria-activedescendant=""
                aria-autocomplete="list"
                autocomplete="off"
                aria-label="Search users, schools, modules, settings, and actions"
            >
            <kbd>Esc</kbd>
        </div>
        <ul class="ui-command-palette__list" id="cc-palette-list" role="listbox" aria-label="Destinations" data-cc-palette-list></ul>
        <div class="ui-command-palette__foot" aria-hidden="true">
            <span>↑↓ navigate</span><span>↵ open</span><span>Esc close</span>
        </div>
    </div>
</div>
