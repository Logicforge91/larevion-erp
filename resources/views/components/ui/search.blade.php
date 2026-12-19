@props([
    'placeholder' => 'Search…',
    'value' => null,
    'name' => 'search',
    'id' => null,
    'shortcut' => '⌘K',
    'clearable' => true,
    'loading' => false,
    'suggestions' => [],
])

@php
    $id ??= 'search-'.uniqid();
    $classes = ['ex-search'];
    $attributes = $attributes->except(['class', 'id', 'name', 'value', 'placeholder'])->merge([
        'id' => $id,
        'class' => implode(' ', array_filter($classes)),
    ]);
    $inputAttributes = $attributes->except(['id', 'class'])->merge([
        'id' => $id.'-input',
        'name' => $name,
        'type' => 'search',
        'value' => $value,
        'placeholder' => $placeholder,
        'class' => 'ex-search__input',
        'autocomplete' => 'off',
        'list' => ! empty($suggestions) ? $id.'-suggestions' : null,
        'aria-autocomplete' => ! empty($suggestions) ? 'list' : 'none',
        'aria-controls' => ! empty($suggestions) ? $id.'-suggestions' : null,
        'role' => 'combobox',
    ]);
@endphp

<label {{ $attributes }}>
    <svg class="ex-search__icon" aria-hidden="true"><use href="#icon-search"/></svg>
    <input {{ $inputAttributes }}>

    @if ($clearable)
        <button type="button" class="ex-search__clear" aria-label="Clear search" @if (! $value) hidden @endif>
            <svg class="icon" aria-hidden="true"><use href="#icon-close"/></svg>
        </button>
    @endif

    @if ($loading)
        <span class="ex-search__loading" aria-hidden="true"></span>
    @endif

    @if ($shortcut)
        <kbd class="ex-search__shortcut">{{ $shortcut }}</kbd>
    @endif
</label>

@if (! empty($suggestions))
    <datalist id="{{ $id }}-suggestions">
        @foreach ($suggestions as $suggestion)
            <option value="{{ is_array($suggestion) ? $suggestion['value'] : $suggestion }}">{{ is_array($suggestion) ? $suggestion['label'] : $suggestion }}</option>
        @endforeach
    </datalist>
@endif

@push('scripts')
    <script>
        (() => {
            document.querySelectorAll('.ex-search:not([data-initialized])').forEach((search) => {
                search.setAttribute('data-initialized', 'true');
                const input = search.querySelector('.ex-search__input');
                const clearBtn = search.querySelector('.ex-search__clear');
                if (!input) return;
                const updateClearButton = () => {
                    if (clearBtn) clearBtn.hidden = !input.value;
                };
                updateClearButton();
                clearBtn?.addEventListener('click', () => {
                    input.value = '';
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.focus();
                });
                input.addEventListener('input', updateClearButton);
            });
        })();
    </script>
@endpush
