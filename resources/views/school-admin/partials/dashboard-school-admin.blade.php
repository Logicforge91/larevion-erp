<main class="content rd-dashboard rd-dashboard--school_admin" id="main-content" tabindex="-1" data-role-dashboard="school_admin">
    <section class="rd-hero">
        <div>
            <div class="eyebrow"><i></i> {{ now()->format('l, d F Y') }}</div>
            <h1>Good {{ $greeting }}{{ auth()->user()?->name ? ', '.auth()->user()->name : '' }}</h1>
            <p>Here’s what’s happening at {{ $school->name }} today — live from school records.</p>
        </div>
        <div class="rd-hero__actions">
            <button type="button" class="btn btn-quiet" data-rd-open="rd-announce-dialog"><svg class="icon icon-sm"><use href="#icon-bell" /></svg>Publish announcement</button>
            <button type="button" class="btn btn-primary" data-rd-open="rd-enquiry-dialog"><svg class="icon icon-sm"><use href="#icon-plus" /></svg>New enquiry</button>
        </div>
    </section>

    <section class="school-admin-status"><div><span class="school-admin-status__dot"></span><strong>School workspace</strong><p>{{ $dashboardContext['branches'] }} branches connected</p></div><span class="school-admin-status__badge">{{ $academicYear }}</span></section>

    <section class="metrics school-admin-metrics" aria-label="School overview metrics">
        @foreach ($metrics as $metric)
            <div class="metric"><div class="metric-icon {{ $metric['tone'] }}"><svg class="icon"><use href="#icon-{{ $metric['icon'] }}" /></svg></div><div class="metric-copy"><strong>{{ $metric['value'] }}</strong><span>{{ $metric['label'] }}</span></div></div>
        @endforeach
    </section>

    <section class="school-admin-quick-actions" id="quick-actions" aria-labelledby="quick-actions-title">
        <div class="section-heading"><div><h2 id="quick-actions-title">Quick actions</h2><p>Jump into the tasks you do most often.</p></div></div>
        <div class="quick-action-grid">
            <a href="{{ route('school-admin.attendance.student') }}"><span class="quick-action-icon blue"><svg class="icon"><use href="#icon-check" /></svg></span><strong>Mark attendance</strong><small>Student attendance</small></a>
            <a href="{{ route('school-admin.admissions.create') }}"><span class="quick-action-icon purple"><svg class="icon"><use href="#icon-plus" /></svg></span><strong>New admission</strong><small>Create application</small></a>
            <button type="button" data-rd-open="rd-enquiry-dialog"><span class="quick-action-icon orange"><svg class="icon"><use href="#icon-users" /></svg></span><strong>New enquiry</strong><small>Capture a lead ({{ $roleDashboardData['newEnquiries'] ?? 0 }} awaiting follow-up)</small></button>
            <a href="{{ route('school-admin.operations.index', ['module' => 'reports']) }}"><span class="quick-action-icon green"><svg class="icon"><use href="#icon-chart" /></svg></span><strong>View reports</strong><small>Academic insights</small></a>
        </div>
    </section>

    <section class="bottom-grid school-admin-dashboard-grid">
        <div class="panel">
            <div class="panel-heading"><div><h2>Today’s attendance</h2><p class="panel-subtitle">Across all branches</p></div><a href="{{ route('school-admin.attendance.student') }}">Details</a></div>
            <div class="admin-progress-list">
                <div><div><span>Students present</span><strong>{{ $attendanceSummary['present'] }} / {{ $attendanceSummary['total'] }}</strong></div><div class="admin-progress"><span style="width:{{ $attendanceSummary['rate'] }}%"></span></div></div>
                <div><div><span>Staff present</span><strong>{{ $attendanceSummary['staffPresent'] }} / {{ $attendanceSummary['staffTotal'] }}</strong></div><div class="admin-progress admin-progress--green"><span style="width:{{ $attendanceSummary['staffRate'] }}%"></span></div></div>
                <div><div><span>Leave requests</span><strong>{{ $attendanceSummary['leaveRequests'] }}</strong></div><div class="admin-progress admin-progress--orange"><span style="width:0%"></span></div></div>
                <div><div><span>Fees collected</span><strong>{{ $roleDashboardData['finance']['collected'] ?? '—' }}</strong></div><div><span>Fees outstanding</span><strong>{{ $roleDashboardData['finance']['outstanding'] ?? '—' }}</strong></div></div>
            </div>
        </div>
        <div class="panel">
            <div class="panel-heading"><div><h2>Admissions pipeline</h2><p class="panel-subtitle">Current academic year</p></div><a href="{{ route('school-admin.admissions.screen', ['screen' => 'applications']) }}">Open</a></div>
            <div class="admin-pipeline">
                <div><strong>{{ $admissionSummary['total'] }}</strong><span>Applications</span></div>
                <div><strong>{{ $admissionSummary['underReview'] }}</strong><span>Under review</span></div>
                <div><strong>{{ $admissionSummary['approved'] }}</strong><span>Approved</span></div>
                <div><strong>{{ $admissionSummary['awaitingDocuments'] }}</strong><span>Awaiting docs</span></div>
            </div>
            <div class="rd-list" style="margin-top:14px">
                @forelse ($roleDashboardData['activity'] ?? [] as $item)
                    <div class="rd-list-item">
                        <span><strong>{{ $item['title'] }}</strong><small>{{ $item['copy'] }}</small></span>
                        <small>{{ $item['time'] }}</small>
                        @if (! empty($item['detailId']))<button type="button" class="portal-row-button" data-rd-detail="{{ $item['detailId'] }}" aria-haspopup="dialog">View</button>@endif
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>No applications yet</strong><span>Recent admission applications will appear here.</span></div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="bottom-grid school-admin-dashboard-grid">
        <div class="panel">
            <div class="panel-heading"><div><h2>Upcoming schedule</h2><p class="panel-subtitle">Next lessons across the school week</p></div><a href="{{ route('school-admin.timetable.class') }}">View timetable</a></div>
            <div class="admin-schedule">
                @forelse ($upcomingSchedule as $item)
                    <div><span class="schedule-time"><strong>{{ $item['day'] }}</strong><small>{{ $item['time'] }}</small></span><span class="schedule-dot {{ $item['tone'] }}"></span><div><strong>{{ $item['title'] }}</strong><small>{{ $item['description'] }}</small></div></div>
                @empty
                    <div class="empty-state"><strong>No upcoming schedule</strong><span>Add timetable entries to see the next lessons here.</span></div>
                @endforelse
            </div>
        </div>
        <div class="panel">
            <div class="panel-heading"><div><h2>Needs your attention</h2><p class="panel-subtitle">Tasks and notifications</p></div><a href="{{ route('school-admin.operations.index', ['module' => 'help-desk']) }}">View all</a></div>
            <div class="admin-attention">
                @forelse ($attentionItems as $item)
                    <a href="{{ $item['url'] }}"><span class="attention-icon {{ $item['tone'] }}">{{ $item['count'] }}</span><span><strong>{{ $item['title'] }}</strong><small>{{ $item['description'] }}</small></span><svg class="icon icon-sm"><use href="#icon-chevron-right" /></svg></a>
                @empty
                    <div class="empty-state"><strong>Nothing needs attention</strong><span>Approvals and alerts will appear here.</span></div>
                @endforelse
            </div>
            <div class="rd-list" style="margin-top:14px">
                @forelse ($roleDashboardData['notices'] ?? [] as $notice)
                    <div class="rd-list-item">
                        <span><strong>{{ $notice['title'] }}</strong><small>{{ $notice['copy'] }}</small></span>
                        @if (! empty($notice['detailId']))<button type="button" class="portal-row-button" data-rd-detail="{{ $notice['detailId'] }}" aria-haspopup="dialog">View</button>@endif
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>No announcements published</strong><span>Announcements you publish appear in portals instantly.</span></div>
                @endforelse
            </div>
        </div>
    </section>

    <dialog class="rd-dialog" id="rd-enquiry-dialog" aria-labelledby="rd-enquiry-title">
        <form class="rd-dialog__panel rd-form" method="post" action="{{ route('school-admin.admissions.enquiries.store') }}">
            @csrf
            <div class="rd-dialog__head">
                <div><span class="rd-dialog__eyebrow">Admissions</span><h2 id="rd-enquiry-title">New admission enquiry</h2></div>
                <button type="button" class="rd-dialog__close" data-rd-close aria-label="Close"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
            </div>
            <div class="rd-form__grid">
                <label><span>First name</span><input name="first_name" required maxlength="100" placeholder="Prospective student"></label>
                <label><span>Last name</span><input name="last_name" maxlength="100"></label>
            </div>
            <div class="rd-form__grid">
                <label><span>Guardian contact</span><input name="guardian_contact" required maxlength="80" placeholder="Phone or email"></label>
                <label><span>Class of interest</span><input name="class_name" required maxlength="80" placeholder="e.g. Grade 5"></label>
            </div>
            <div class="rd-form__grid">
                <label><span>Source</span><select name="source" required><option value="walk-in">Walk-in</option><option value="website">Website</option><option value="referral">Referral</option><option value="phone">Phone</option><option value="event">Event</option></select></label>
                <label><span>Follow-up date</span><input name="follow_up_at" type="date"></label>
            </div>
            <label><span>Notes</span><textarea name="notes" rows="3" maxlength="2000" placeholder="Anything the admissions team should know"></textarea></label>
            <div class="rd-dialog__actions">
                <button type="button" class="portal-outline-button" data-rd-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><svg class="icon icon-sm"><use href="#icon-plus" /></svg>Save enquiry</button>
            </div>
        </form>
    </dialog>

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
                <button type="submit" class="btn btn-primary"><svg class="icon icon-sm"><use href="#icon-bell" /></svg>Publish announcement</button>
            </div>
            <p class="rd-form__hint">Appears immediately in the parent, student and teacher portals.</p>
        </form>
    </dialog>
</main>
