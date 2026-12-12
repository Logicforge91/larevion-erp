<main class="content rd-dashboard rd-dashboard--school_owner" id="main-content" tabindex="-1" data-role-dashboard="school_owner">
    <section class="rd-hero">
        <div>
            <span class="portal-eyebrow" style="color:#e9a426">Institution governance</span>
            <h1>School owner overview</h1>
            <p>Branches, enrolment and finances for {{ $school->name }} — verified school records only.</p>
        </div>
        <div class="rd-hero__actions">
            <button type="button" class="btn btn-primary" data-rd-open="rd-branch-dialog" @disabled(! ($roleDashboardData['canBranch'] ?? false))><svg class="icon icon-sm"><use href="#icon-plus" /></svg>Add branch</button>
            <a class="btn btn-quiet" href="{{ route('school-admin.operations.index', ['module' => 'reports']) }}"><svg class="icon icon-sm"><use href="#icon-chart" /></svg>Institution reports</a>
        </div>
    </section>

    <section class="metrics school-admin-metrics" aria-label="Institution summary">
        @foreach ($metrics as $metric)
            <div class="metric"><div class="metric-icon {{ $metric['tone'] }}"><svg class="icon"><use href="#icon-{{ $metric['icon'] }}" /></svg></div><div class="metric-copy"><strong>{{ $metric['value'] }}</strong><span>{{ $metric['label'] }}</span></div></div>
        @endforeach
    </section>

    <section class="rd-grid-2">
        <div class="panel">
            <div class="panel-heading"><div><h2>Branches</h2><p class="panel-subtitle">Students &amp; applications per campus</p></div><a href="{{ route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'branches']) }}">Manage branches</a></div>
            <div class="rd-list">
                @forelse ($roleDashboardData['branches'] ?? [] as $branch)
                    <div class="rd-list-item">
                        <span class="portal-stat-icon portal-stat-icon--purple"><svg class="icon icon-sm"><use href="#icon-branch" /></svg></span>
                        <span><strong>{{ $branch['name'] }} <small>({{ $branch['code'] }})</small></strong><small>{{ $branch['students'] }} students · {{ $branch['applications'] }} applications</small></span>
                        @if (! empty($branch['detailId']))<button type="button" class="portal-row-button" data-rd-detail="{{ $branch['detailId'] }}" aria-haspopup="dialog">View</button>@endif
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>No branches configured</strong><span>Add your first branch to start tracking campuses.</span></div>
                @endforelse
            </div>
        </div>

        <div class="panel">
            <div class="panel-heading"><div><h2>Institution finance</h2><p class="panel-subtitle">Fee collections to date</p></div><a href="{{ route('school-admin.finance.index') }}">Finance</a></div>
            <div class="rd-list">
                <div class="rd-list-item"><span><strong>Collected</strong><small>Recorded fee payments</small></span><span class="rd-chip">{{ $roleDashboardData['finance']['collected'] ?? '—' }}</span></div>
                <div class="rd-list-item"><span><strong>Outstanding</strong><small>Open invoice balances</small></span><span class="rd-chip">{{ $roleDashboardData['finance']['outstanding'] ?? '—' }}</span></div>
                <div class="rd-list-item"><span><strong>Students</strong><small>Current roster</small></span><span class="rd-chip">{{ number_format($admissionSummary['total'] ?? 0) }} applications</span></div>
            </div>
            <div class="panel-heading" style="margin-top:18px"><div><h2>Today’s attendance</h2><p class="panel-subtitle">Across all branches</p></div></div>
            <div class="admin-progress-list">
                <div><div><span>Students present</span><strong>{{ $attendanceSummary['present'] }} / {{ $attendanceSummary['total'] }}</strong></div><div class="admin-progress"><span style="width:{{ $attendanceSummary['rate'] }}%"></span></div></div>
                <div><div><span>Staff present</span><strong>{{ $attendanceSummary['staffPresent'] }} / {{ $attendanceSummary['staffTotal'] }}</strong></div><div class="admin-progress admin-progress--green"><span style="width:{{ $attendanceSummary['staffRate'] }}%"></span></div></div>
            </div>
        </div>
    </section>

    <dialog class="rd-dialog" id="rd-branch-dialog" aria-labelledby="rd-branch-title">
        <form class="rd-dialog__panel rd-form" method="post" action="{{ route('school-admin.branches.store') }}">
            @csrf
            <div class="rd-dialog__head">
                <div><span class="rd-dialog__eyebrow">Branches</span><h2 id="rd-branch-title">Add branch</h2></div>
                <button type="button" class="rd-dialog__close" data-rd-close aria-label="Close"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
            </div>
            <div class="rd-form__grid">
                <label><span>Branch name</span><input name="name" required maxlength="150" placeholder="e.g. North Campus"></label>
                <label><span>Code</span><input name="code" required maxlength="30" pattern="[A-Za-z0-9_-]+" placeholder="e.g. NORTH"></label>
            </div>
            <div class="rd-form__grid">
                <label><span>Phone</span><input name="phone" maxlength="40" placeholder="Campus phone"></label>
                <label><span>Address</span><input name="address" maxlength="2000" placeholder="Campus address"></label>
            </div>
            <div class="rd-dialog__actions">
                <button type="button" class="portal-outline-button" data-rd-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><svg class="icon icon-sm"><use href="#icon-plus" /></svg>Create branch</button>
            </div>
        </form>
    </dialog>
</main>
