@props([
    'action' => null,
    'method' => 'GET',
    'searchName' => 'search',
    'searchPlaceholder' => 'Search…',
    'searchValue' => null,
    'savedViews' => true,
])

{{-- Search/filter bar with saved views (client-only enhancement).
     The form keeps its historic GET semantics; edunexa.js persists named
     field sets in localStorage and offers them in the views select. --}}
<form
    {{ $attributes->merge(['class' => 'ui-filter-bar', 'role' => 'search']) }}
    data-cc-filter-bar
    @if ($action) action="{{ $action }}" @endif
    method="{{ $method }}"
>
    @if ($searchName)
        <x-ui.input
            class="ui-filter-bar__search"
            :label="null"
            :name="$searchName"
            type="search"
            :placeholder="$searchPlaceholder"
            :value="$searchValue"
            data-cc-filter-search
        />
    @endif

    {{ $slot }}

    <div class="ui-filter-bar__actions">
        <button class="ui-button ui-button--outline" type="submit">Apply filters</button>
        @if ($savedViews)
            <span class="ui-filter-bar__views">
                <label>
                    <span class="sr-only">Saved views</span>
                    <select data-cc-saved-views aria-label="Saved views">
                        <option value="">Saved views</option>
                    </select>
                </label>
                <button class="ui-button ui-button--quiet" type="button" data-cc-save-view>Save view</button>
            </span>
        @endif
        @if (isset($actions)){{ $actions }}@endif
    </div>
</form>
