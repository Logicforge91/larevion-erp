<main class="portal-content rd-dashboard rd-dashboard--principal" id="portal-main-content" tabindex="-1" data-role-dashboard="principal">
    <section class="hr-figma-dashboard" aria-label="Principal dashboard sample data">
        <div class="hr-figma-dashboard__breadcrumb">Principal / Dashboard</div>
        <div class="hr-figma-dashboard__heading"><div><h1>Dashboard</h1><p>Overview of your assigned workspace · Sample data</p></div><a href="{{ route('school-admin.operations.screen', ['module' => 'reports', 'screen' => 'academic-reports']) }}">View reports</a></div>
        <div class="hr-figma-dashboard__metrics">@foreach (['Classes' => '24', 'Attendance' => '96.4%', 'Marks in review' => '8', 'Open requests' => '5'] as $label => $value)<article><span>{{ $label }}</span><strong>{{ $value }}</strong><small>Current period</small></article>@endforeach</div>
        <div class="hr-figma-dashboard__grid"><article class="hr-figma-dashboard__panel"><h2>Activity overview</h2><p>Current academic year · illustrative</p><div class="hr-figma-dashboard__chart" aria-label="Illustrative monthly activity">@foreach ([98,126,80,142,110,157,123,141,166,135,179,146] as $height)<div><span style="height: {{ $height }}px"></span><small>{{ str_split('JFMAMJJASOND')[$loop->index] }}</small></div>@endforeach</div></article><article class="hr-figma-dashboard__panel"><h2>Priority tasks</h2>@foreach (['Academic calendar', 'Timetable', 'Class performance', 'Attendance review'] as $task)<div class="hr-figma-dashboard__task"><span><strong>{{ $task }}</strong><small>Review details</small></span><b>Review</b></div>@endforeach</article></div>
        <article class="hr-figma-dashboard__panel hr-figma-dashboard__activity"><h2>Recent activity</h2>@foreach (['Academic calendar', 'Timetable', 'Class performance'] as $item)<div><strong>{{ $item }}</strong><span>Updated record · Today</span><b>Completed</b></div>@endforeach</article>
    </section>
    <div class="hr-legacy-dashboard">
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
                            <span class="rd-bars__bar"></span>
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

    <x-rd.announcement-dialog :user-name="$currentUserName ?? ''" />

    @include('portal.partials.rd-leave-review-dialog')
    </div>
</main>
