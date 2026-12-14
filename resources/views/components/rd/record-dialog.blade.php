@props([
    'id',
    'action',
    'title',
    'eyebrow' => 'Workspace record',
    'submit' => 'Save record',
    'statuses' => [],
    'nameLabel' => 'Title',
    'namePlaceholder' => '',
    'detailLabel' => 'Reference or detail',
    'detailPlaceholder' => '',
    'ownerLabel' => 'Owner',
    'ownerPlaceholder' => '',
    'notesLabel' => 'Notes',
    'notesPlaceholder' => '',
    'defaultStatus' => 'active',
    'hint' => null,
])
<dialog class="rd-dialog" id="{{ $id }}" aria-labelledby="{{ $id }}-title">
    <form class="rd-dialog__panel rd-form" method="post" action="{{ $action }}">
        @csrf
        <div class="rd-dialog__head">
            <div><span class="rd-dialog__eyebrow">{{ $eyebrow }}</span><h2 id="{{ $id }}-title">{{ $title }}</h2></div>
            <button type="button" class="rd-dialog__close" data-rd-close aria-label="Close"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
        </div>
        <label><span>{{ $nameLabel }}</span><input name="name" required maxlength="180" placeholder="{{ $namePlaceholder }}"></label>
        <label><span>{{ $detailLabel }}</span><input name="detail" maxlength="255" placeholder="{{ $detailPlaceholder }}"></label>
        <div class="rd-form__grid">
            <label><span>{{ $ownerLabel }}</span><input name="owner" maxlength="180" placeholder="{{ $ownerPlaceholder }}"></label>
            <label><span>Status</span><select name="status" required>@foreach ($statuses as $value => $label)<option value="{{ $value }}" @selected($value === $defaultStatus)>{{ $label }}</option>@endforeach</select></label>
        </div>
        <label><span>{{ $notesLabel }}</span><textarea name="notes" rows="3" maxlength="5000" placeholder="{{ $notesPlaceholder }}"></textarea></label>
        <div class="rd-dialog__actions">
            <button type="button" class="portal-outline-button" data-rd-close>Cancel</button>
            <button type="submit" class="btn btn-primary"><svg class="icon icon-sm"><use href="#icon-plus" /></svg>{{ $submit }}</button>
        </div>
        @if ($hint)<p class="rd-form__hint">{{ $hint }}</p>@endif
    </form>
</dialog>
