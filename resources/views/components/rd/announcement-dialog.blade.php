@props(['userName' => ''])
<dialog class="rd-dialog" id="rd-announce-dialog" aria-labelledby="rd-announce-title">
    <form class="rd-dialog__panel rd-form" method="post" action="{{ route('school-admin.workspace.records.store', ['module' => 'communication', 'screen' => 'announcements']) }}">
        @csrf
        <div class="rd-dialog__head">
            <div><span class="rd-dialog__eyebrow">Communication</span><h2 id="rd-announce-title">Publish announcement</h2></div>
            <button type="button" class="rd-dialog__close" data-rd-close aria-label="Close"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
        </div>
        <label><span>Announcement title</span><input name="name" required maxlength="180" placeholder="e.g. School closed Friday for training"></label>
        <label><span>Summary</span><input name="detail" maxlength="255" placeholder="One-line summary shown in portals"></label>
        <div class="rd-form__grid">
            <label><span>Published by</span><input name="owner" maxlength="180" value="{{ $userName }}" placeholder="Your name"></label>
            <label><span>Effective date</span><input name="effective_date" type="date" value="{{ now()->toDateString() }}"></label>
        </div>
        <label><span>Details</span><textarea name="notes" rows="4" maxlength="5000" placeholder="Full announcement text"></textarea></label>
        <input type="hidden" name="status" value="active">
        <div class="rd-dialog__actions">
            <button type="button" class="portal-outline-button" data-rd-close>Cancel</button>
            <button type="submit" class="btn btn-primary"><svg class="icon icon-sm"><use href="#icon-bell" /></svg>Publish announcement</button>
        </div>
        <p class="rd-form__hint">Appears immediately in the parent, student and teacher portals.</p>
    </form>
</dialog>
