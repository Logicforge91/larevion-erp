@php($rdDetails = $details ?? [])
@if (! empty($rdDetails))
    <dialog class="rd-dialog" id="rd-detail-dialog" aria-labelledby="rd-detail-title">
        <div class="rd-dialog__panel">
            <div class="rd-dialog__head">
                <div>
                    <span class="rd-dialog__eyebrow" data-rd-detail-eyebrow>Details</span>
                    <h2 id="rd-detail-title" data-rd-detail-title>Record details</h2>
                </div>
                <button type="button" class="rd-dialog__close" data-rd-close aria-label="Close details"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
            </div>
            <dl class="rd-detail-rows" data-rd-detail-rows></dl>
            <div class="rd-dialog__actions">
                <button type="button" class="portal-outline-button" data-rd-close>Close</button>
            </div>
        </div>
    </dialog>
    <script type="application/json" id="rd-detail-data">@json($rdDetails)</script>
    @push('scripts')
        @vite('resources/js/role-dashboard.js')
    @endpush
@endif
