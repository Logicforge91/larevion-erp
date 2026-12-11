<main class="portal-content rd-dashboard rd-dashboard--principal" id="portal-main-content" tabindex="-1" data-role-dashboard="principal">
    <div class="portal-breadcrumb"><span>{{ $portal['portalLabel'] }}</span><i>/</i><strong>Overview</strong></div>

    <section class="rd-hero">
        <div>
            <span class="portal-eyebrow">{{ $portal['eyebrow'] }}</span>
            <h1>{{ $portal['greeting'] }}, {{ $portal['name'] }}</h1>
            <p>{{ $portal['welcomeCopy'] }} Attendance, admissions and leave decisions that need leadership attention today.</p>
        </div>
        <div class="rd-hero__actions">
            <button type="button" class="portal-primary-button" data-rd-open="rd-announce-dialog" @disabled(! ($dashboard['canAnnounce'] ?? false))><svg class="icon icon-sm"><use href="#icon-bell" /></svg>Publish announcement</button>
            <a class="portal-outline-button" href="{{ $portal['quickRoute'] }}"><svg class="icon icon-sm"><use href="#icon-chart" /></svg>{{ $portal['quickLabel'] }}</a>
        </div>
    </section>

    <section class="portal-role-context">
        <span class="portal-role-context__icon"><svg class="icon icon-sm"><use href="#icon-school" /></svg></span>
        <span><small>Current school</small><strong>{{ $portal['school'] }}</strong></span>
        <span class="portal-identity-status"><i></i>Average published result: {{ $dashboard['averageResult'] ?? '—' }}</span>
    </section>

    @include('portal.partials.rd-metrics', ['metrics' => $dashboard['metrics'] ?? $portal['stats'], 'label' => 'Leadership summary'])

    <section class="rd-grid-2">
        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">Attendance trend</span><h2>Last five school days</h2></div><a class="portal-text-button" href="{{ route('school-admin.attendance.index') }}">Attendance <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a></div>
            @if (! empty($dashboard['trend']))
                <div class="rd-bars" aria-label="Attendance rate by day">
                    @foreach ($dashboard['trend'] as $point)
                        <div class="rd-bars__col">
                            <strong>{{ $point['rate'] ? round($point['rate']).'%' : '—' }}</strong>
                            <span class="rd-bars__bar" style="height: {{ max(4, $point['height']) }}px"></span>
                            <small>{{ $point['label'] }}</small>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rd-empty-note"><strong>No attendance recorded yet</strong><span>Daily attendance rates will chart here once registers are submitted.</span></div>
            @endif
        </article>

        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">Academic structure</span><h2>Classes</h2></div><a class="portal-text-button" href="{{ route('school-admin.academics.index') }}">Academics <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a></div>
            <div class="rd-list">
                @forelse ($dashboard['classes'] ?? [] as $class)
                    <div class="rd-list-item">
                        <span class="portal-stat-icon portal-stat-icon--purple"><svg class="icon icon-sm"><use href="#icon-school" /></svg></span>
                        <span><strong>{{ $class['name'] }}</strong><small>{{ $class['sections'] }} sections</small></span>
                        <span class="rd-chip">{{ $class['students'] }} students</span>
                        @if (! empty($class['detailId']))<button type="button" class="portal-row-button" data-rd-detail="{{ $class['detailId'] }}" aria-haspopup="dialog">View</button>@endif
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>No classes configured</strong><span>Academic classes will appear here once set up.</span></div>
                @endforelse
            </div>
        </article>
    </section>

    <section class="rd-grid-2">
        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">Needs a decision</span><h2>Leave queue</h2></div></div>
            <div class="rd-list">
                @forelse ($dashboard['leaveQueue'] ?? [] as $item)
                    <div class="rd-list-item">
                        <span class="portal-stat-icon portal-stat-icon--orange"><svg class="icon icon-sm"><use href="#icon-calendar" /></svg></span>
                        <span><strong>{{ $item['who'] }}</strong><small>{{ $item['type'] }} leave · {{ $item['dates'] }}</small></span>
                        @if (! empty($item['detailId']))<button type="button" class="portal-row-button" data-rd-detail="{{ $item['detailId'] }}" aria-haspopup="dialog">View</button>@endif
                        <button type="button" class="portal-primary-button" data-rd-set-dialog="rd-review-dialog" data-rd-leave-id="{{ $item['id'] ?? '' }}" data-rd-leave-who="{{ $item['who'] }}">Review</button>
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>Queue is clear</strong><span>No leave requests are waiting for a decision.</span></div>
                @endforelse
            </div>
        </article>

        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">Live records</span><h2>Recent activity</h2></div></div>
            @include('portal.partials.rd-activity', ['activity' => $dashboard['activity'] ?? [], 'emptyTitle' => 'No activity recorded', 'emptyCopy' => 'School records updated by your team will appear here.'])
        </article>
    </section>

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
                <label><span>Published by</span><input name="owner" maxlength="180" value="{{ auth()->user()?->name }}" placeholder="Your name"></label>
                <label><span>Effective date</span><input name="effective_date" type="date" value="{{ now()->toDateString() }}"></label>
            </div>
            <label><span>Details</span><textarea name="notes" rows="4" maxlength="5000" placeholder="Full announcement text"></textarea></label>
            <input type="hidden" name="status" value="active">
            <div class="rd-dialog__actions">
                <button type="button" class="portal-outline-button" data-rd-close>Cancel</button>
                <button type="submit" class="portal-primary-button"><svg class="icon icon-sm"><use href="#icon-bell" /></svg>Publish announcement</button>
            </div>
            <p class="rd-form__hint">Appears immediately in the parent, student and teacher portals.</p>
        </form>
    </dialog>

    @include('portal.partials.rd-leave-review-dialog')
</main>
