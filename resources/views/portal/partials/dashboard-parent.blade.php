<main class="portal-content rd-dashboard rd-dashboard--parent" id="portal-main-content" tabindex="-1" data-role-dashboard="parent">
    <div class="portal-breadcrumb"><span>{{ $portal['portalLabel'] }}</span><i>/</i><strong>Home</strong></div>

    <section class="rd-hero">
        <div>
            <span class="portal-eyebrow">{{ $portal['eyebrow'] }}</span>
            <h1>{{ $portal['greeting'] }}, {{ $portal['name'] }}</h1>
            <p>{{ $portal['welcomeCopy'] }} Attendance, fees, homework and school notices for your child — all live.</p>
        </div>
        <div class="rd-hero__actions">
            <button type="button" class="portal-primary-button" data-rd-open="rd-leave-dialog" @disabled(! ($dashboard['canRequestLeave'] ?? false))><svg class="icon icon-sm"><use href="#icon-calendar" /></svg>Request leave</button>
            @if ($linkedStudents->count() > 1)<a class="portal-outline-button" href="#portal-student-switcher"><svg class="icon icon-sm"><use href="#icon-users" /></svg>Switch child</a>@endif
        </div>
    </section>

    <section class="portal-child-card">
        <span class="portal-child-avatar">{{ $portal['child']['initials'] }}</span>
        <span><small>Selected child</small><strong>{{ $portal['child']['name'] }}</strong><em>{{ $portal['child']['class'] }}</em></span>
        @if ($linkedStudents->count() > 1)<a href="#portal-student-switcher" aria-label="Change selected child"><svg class="icon icon-sm"><use href="#icon-chevron" /></svg></a>@endif
    </section>

    @include('portal.partials.rd-metrics', ['metrics' => $dashboard['metrics'] ?? $portal['stats'], 'label' => 'Student summary'])

    <section class="rd-grid-2">
        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">Fees</span><h2>Invoices &amp; receipts</h2></div><a class="portal-text-button" href="{{ route('parent.screen', ['screen' => 'fees', 'student_id' => $selectedStudentId]) }}">Fees <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a></div>
            <div class="rd-list">
                @forelse ($dashboard['invoices'] ?? [] as $invoice)
                    <div class="rd-list-item">
                        <span class="portal-stat-icon portal-stat-icon--{{ ($invoice['tone'] ?? '') === 'approved' ? 'green' : 'orange' }}"><svg class="icon icon-sm"><use href="#icon-calculator" /></svg></span>
                        <span><strong>{{ $invoice['number'] }} · {{ $invoice['title'] }}</strong><small>{{ $invoice['date'] }} · Balance {{ $invoice['balance'] }} of {{ $invoice['amount'] }}</small></span>
                        <em class="portal-status portal-status--{{ $invoice['tone'] ?? 'warning' }}">{{ $invoice['status'] }}</em>
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>No fee invoices yet</strong><span>Invoices issued by the school will appear here.</span></div>
                @endforelse
            </div>
            @if (! empty($dashboard['receipts']))
                <h3 style="margin:18px 0 10px">Latest receipts</h3>
                <div class="rd-list">
                    @foreach (array_slice($dashboard['receipts'], 0, 3) as $receipt)
                        <div class="rd-list-item">
                            <span><strong>{{ $receipt['number'] }}</strong><small>{{ $receipt['date'] ?? '' }} · {{ $receipt['description'] ?? '' }}</small></span>
                            <span class="rd-chip">{{ $receipt['amount'] ?? '' }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </article>

        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">Stay connected</span><h2>Latest activity</h2></div><a class="portal-text-button" href="{{ route('parent.screen', ['screen' => 'communication', 'student_id' => $selectedStudentId]) }}">Notices <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a></div>
            @include('portal.partials.rd-activity', ['activity' => $dashboard['activity'] ?? [], 'emptyTitle' => 'No activity recorded', 'emptyCopy' => 'Notices, leave decisions and payments will appear here.'])
            @if (! empty($dashboard['meeting']))
                <div class="rd-empty-note" style="margin-top:14px">
                    <strong>Next teacher meeting</strong>
                    <span>{{ $dashboard['meeting']['teacher'] ?? '—' }} · {{ $dashboard['meeting']['date'] ?? '—' }} at {{ $dashboard['meeting']['time'] ?? '—' }} ({{ $dashboard['meeting']['status'] ?? '—' }})</span>
                </div>
            @endif
        </article>
    </section>

    <section class="portal-section">
        <div class="portal-section-heading"><div><span class="portal-eyebrow">Stay connected</span><h2>Quick access</h2></div></div>
        <div class="portal-quick-grid">
            @foreach ($portal['quickAccess'] as $item)
                <a class="portal-quick-card portal-quick-card--{{ ['purple', 'blue', 'green', 'orange'][$loop->index % 4] }}" href="{{ $item['href'] }}">
                    <span><svg class="icon icon-sm"><use href="#icon-{{ $item['icon'] }}" /></svg></span>
                    <strong>{{ $item['label'] }}</strong><small>{{ $item['hint'] }}</small>
                </a>
            @endforeach
        </div>
    </section>

    <dialog class="rd-dialog" id="rd-leave-dialog" aria-labelledby="rd-leave-title">
        <form class="rd-dialog__panel rd-form" method="post" data-rd-ajax="/api/v1/attendance/leaves" data-rd-mode="json" data-rd-success="Leave request submitted for school review.">
            <div class="rd-dialog__head">
                <div><span class="rd-dialog__eyebrow">Leave</span><h2 id="rd-leave-title">Request leave for {{ $portal['child']['name'] }}</h2></div>
                <button type="button" class="rd-dialog__close" data-rd-close aria-label="Close"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
            </div>
            <div class="rd-form__error" data-rd-error hidden></div>
            <input type="hidden" name="student_id" value="{{ $dashboard['studentId'] ?? $selectedStudentId }}">
            <label><span>Leave type</span>
                <select name="leave_type" required>
                    <option value="sick">Sick leave</option>
                    <option value="medical">Medical leave</option>
                    <option value="family">Family leave</option>
                    <option value="personal">Personal leave</option>
                    <option value="other">Other</option>
                </select>
            </label>
            <div class="rd-form__grid">
                <label><span>From date</span><input name="starts_on" type="date" required value="{{ now()->toDateString() }}"></label>
                <label><span>To date</span><input name="ends_on" type="date" required value="{{ now()->toDateString() }}"></label>
            </div>
            <label><span>Reason</span><textarea name="reason" rows="3" required maxlength="2000" placeholder="Tell the school why leave is needed"></textarea></label>
            <div class="rd-dialog__actions">
                <button type="button" class="portal-outline-button" data-rd-close>Cancel</button>
                <button type="submit" class="portal-primary-button"><svg class="icon icon-sm"><use href="#icon-calendar" /></svg>Submit leave request</button>
            </div>
            <p class="rd-form__hint">The school reviews every request — you can track the decision in the activity list above.</p>
        </form>
    </dialog>
</main>
