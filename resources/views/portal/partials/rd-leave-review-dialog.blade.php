<dialog class="rd-dialog" id="rd-review-dialog" aria-labelledby="rd-review-title">
    <form class="rd-dialog__panel rd-form" method="post" data-rd-ajax="/api/v1/attendance/leaves/{id}/review" data-rd-mode="json" data-rd-success="Leave decision recorded.">
        <div class="rd-dialog__head">
            <div><span class="rd-dialog__eyebrow">Leave review</span><h2 id="rd-review-title">Review leave request</h2></div>
            <button type="button" class="rd-dialog__close" data-rd-close aria-label="Close"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
        </div>
        <div class="rd-form__error" data-rd-error hidden></div>
        <input type="hidden" name="id" data-rd-set-from="rdLeaveId">
        <p class="rd-form__hint" style="margin:0">Applicant: <strong data-rd-review-who></strong></p>
        <label><span>Decision</span>
            <select name="decision" required>
                <option value="approved">Approve leave</option>
                <option value="rejected">Reject leave</option>
            </select>
        </label>
        <label><span>Review note (optional)</span><textarea name="review_note" rows="3" maxlength="2000" placeholder="Add a note the applicant will see"></textarea></label>
        <div class="rd-dialog__actions">
            <button type="button" class="portal-outline-button" data-rd-close>Cancel</button>
            <button type="submit" class="portal-primary-button"><svg class="icon icon-sm"><use href="#icon-check" /></svg>Record decision</button>
        </div>
    </form>
</dialog>
