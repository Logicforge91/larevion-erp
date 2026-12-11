<main class="portal-content rd-dashboard rd-dashboard--accountant" id="portal-main-content" tabindex="-1" data-role-dashboard="accountant">
    <div class="portal-breadcrumb"><span>{{ $portal['portalLabel'] }}</span><i>/</i><strong>Overview</strong></div>

    <section class="rd-hero">
        <div>
            <span class="portal-eyebrow">{{ $portal['eyebrow'] }}</span>
            <h1>{{ $portal['greeting'] }}, {{ $portal['name'] }}</h1>
            <p>{{ $portal['welcomeCopy'] }} Collections, outstanding balances and overdue invoices — recorded against live fee invoices.</p>
        </div>
        <div class="rd-hero__actions">
            <button type="button" class="portal-primary-button" data-rd-open="rd-payment-dialog" @disabled(! ($dashboard['canRecordPayment'] ?? false) || empty($dashboard['outstandingOptions']))><svg class="icon icon-sm"><use href="#icon-calculator" /></svg>Record payment</button>
            <a class="portal-outline-button" href="{{ $portal['quickRoute'] }}"><svg class="icon icon-sm"><use href="#icon-report" /></svg>{{ $portal['quickLabel'] }}</a>
        </div>
    </section>

    <section class="portal-role-context">
        <span class="portal-role-context__icon"><svg class="icon icon-sm"><use href="#icon-calculator" /></svg></span>
        <span><small>Finance workspace</small><strong>{{ $portal['school'] }}</strong></span>
        <span class="portal-identity-status"><i></i>Collection rate: {{ $dashboard['collectionRate'] ?? 0 }}%</span>
    </section>

    @include('portal.partials.rd-metrics', ['metrics' => $dashboard['metrics'] ?? $portal['stats'], 'label' => 'Finance summary'])

    <section class="rd-grid-2">
        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">Collection health</span><h2>Collected vs outstanding</h2></div></div>
            <div class="rd-list">
                <div class="rd-list-item">
                    <span><strong>Collection rate {{ $dashboard['collectionRate'] ?? 0 }}%</strong><small>Share of billed fees already collected</small>
                        <span class="rd-progress" style="margin-top:8px"><span style="width:{{ $dashboard['collectionRate'] ?? 0 }}%"></span></span>
                    </span>
                </div>
            </div>
            <h3 style="margin:18px 0 10px">Recent payments</h3>
            @include('portal.partials.rd-activity', ['activity' => $dashboard['activity'] ?? [], 'emptyTitle' => 'No payments recorded yet', 'emptyCopy' => 'Fee payments will appear here once recorded against an invoice.'])
        </article>

        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">Fee invoices</span><h2>Latest invoices</h2></div><a class="portal-text-button" href="{{ route('school-admin.finance.index') }}">Fee management <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a></div>
            <div class="rd-list">
                @forelse ($dashboard['invoices'] ?? [] as $invoice)
                    <div class="rd-list-item">
                        <span class="portal-stat-icon portal-stat-icon--{{ $invoice['tone'] }}"><svg class="icon icon-sm"><use href="#icon-report" /></svg></span>
                        <span><strong>{{ $invoice['number'] }} · {{ $invoice['student'] }}</strong><small>Total {{ $invoice['total'] }} · Balance {{ $invoice['balance'] }}</small></span>
                        <em class="portal-status portal-status--{{ $invoice['tone'] }}">{{ $invoice['status'] }}</em>
                        @if (! empty($invoice['detailId']))<button type="button" class="portal-row-button" data-rd-detail="{{ $invoice['detailId'] }}" aria-haspopup="dialog">View</button>@endif
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>No fee invoices yet</strong><span>Invoices generated for students will appear here.</span></div>
                @endforelse
            </div>
        </article>
    </section>

    <dialog class="rd-dialog" id="rd-payment-dialog" aria-labelledby="rd-payment-title">
        <form class="rd-dialog__panel rd-form" method="post" data-rd-ajax="/api/v1/schools/{school_id}/fee-invoices/{invoice_id}/payments" data-rd-mode="json" data-rd-success="Payment recorded against the invoice.">
            <div class="rd-dialog__head">
                <div><span class="rd-dialog__eyebrow">Finance</span><h2 id="rd-payment-title">Record fee payment</h2></div>
                <button type="button" class="rd-dialog__close" data-rd-close aria-label="Close"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
            </div>
            <div class="rd-form__error" data-rd-error hidden></div>
            <input type="hidden" name="school_id" value="{{ $dashboard['schoolId'] ?? '' }}">
            <label><span>Invoice with balance due</span>
                <select name="invoice_id" data-rd-balance-for="rd-payment-amount" required>
                    <option value="">Select an invoice</option>
                    @foreach ($dashboard['outstandingOptions'] ?? [] as $option)
                        <option value="{{ $option['id'] }}" data-balance="{{ $option['balance'] }}" data-balance-label="{{ $option['label'] }}">{{ $option['label'] }}</option>
                    @endforeach
                </select>
            </label>
            <div class="rd-form__grid">
                <label><span>Amount</span><input id="rd-payment-amount" name="amount" type="number" min="0.01" step="0.01" required></label>
                <label><span>Payment method</span>
                    <select name="payment_method" required>
                        <option value="cash">Cash</option>
                        <option value="cheque">Cheque</option>
                        <option value="card">Card</option>
                        <option value="bank_transfer">Bank transfer</option>
                        <option value="online">Online</option>
                        <option value="upi">UPI</option>
                    </select>
                </label>
            </div>
            <div class="rd-form__grid">
                <label><span>Receipt number</span><input name="receipt_number" required maxlength="50" placeholder="e.g. RCT-2026-001"></label>
                <label><span>Paid date</span><input name="paid_at" type="date" value="{{ now()->toDateString() }}"></label>
            </div>
            <label><span>Reference (optional)</span><input name="reference" maxlength="120" placeholder="Transaction / cheque reference"></label>
            <p class="rd-form__hint" data-rd-balance-hint></p>
            <div class="rd-dialog__actions">
                <button type="button" class="portal-outline-button" data-rd-close>Cancel</button>
                <button type="submit" class="portal-primary-button"><svg class="icon icon-sm"><use href="#icon-check" /></svg>Record payment</button>
            </div>
        </form>
    </dialog>
</main>
