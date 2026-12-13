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

<?php
$id = $id ?? 'search-' . uniqid();
$classes = ['ex-search'];

$attributes = array_merge(
    $attributes->except(['class', 'id', 'name', 'value', 'placeholder'])->toArray(),
    [
        'id' => $id,
        'class' => implode(' ', array_filter($classes)),
    ]
);

$inputAttributes = array_merge(
    $attributes->except(['class', 'id', 'name', 'value', 'placeholder', 'clearable', 'loading', 'shortcut', 'suggestions'])->toArray(),
    [
        'id' => $id . '-input',
        'name' => $name,
        'type' => 'search',
        'value' => $value,
        'placeholder' => $placeholder,
        'class' => 'ex-search__input',
        'autocomplete' => 'off',
        'aria-autocomplete' => !empty($suggestions) ? 'list' : 'none',
        'aria-controls' => !empty($suggestions) ? $id . '-suggestions' : null,
        'role' => 'combobox',
    ]
);
?>

<label {{ $attributes }}>
    <svg class="ex-search__icon" aria-hidden="true"><use href="#icon-search"/></svg>
    <input {{ $inputAttributes }}>
    
    @if($clearable && $value)
        <button type="button" class="ex-search__clear" aria-label="Clear search" tabindex="-1">
            <svg class="icon" aria-hidden="true"><use href="#icon-close"/></svg>
        </button>
    @endif
    
    @if($loading)
        <span class="ex-search__loading" aria-hidden="true"></span>
    @endif
    
    @if($shortcut)
        <kbd class="ex-search__shortcut">{{ $shortcut }}</kbd>
    @endif
</label>

@if(!empty($suggestions))
    <datalist id="{{ $id }}-suggestions">
        @foreach($suggestions as $suggestion)
            <option value="{{ is_array($suggestion) ? $suggestion['value'] : $suggestion }}">{{ is_array($suggestion) ? $suggestion['label'] : $suggestion }}</option>
        @endforeach
    </datalist>
@endif

@push('scripts')
    <script>
        (() => {
            const search = document.currentScript?.closest('.ex-search');
            if (!search || search.hasAttribute('data-initialized')) return;
            search.setAttribute('data-initialized', 'true');
            
            const input = search.querySelector('.ex-search__input');
            const clearBtn = search.querySelector('.ex-search__clear');
            
            if (clearBtn) {
                clearBtn.addEventListener('click', () => {
                    input.value = '';
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.focus();
                });
            }
            
            // Toggle clear button visibility
            input.addEventListener('input', () => {
                if (clearBtn) {
                    clearBtn.style.display = input.value ? 'grid' : 'none';
                }
            });
        })();
    </script>
@endpush