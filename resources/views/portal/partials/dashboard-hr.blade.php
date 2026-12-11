<main class="portal-content rd-dashboard rd-dashboard--hr" id="portal-main-content" tabindex="-1" data-role-dashboard="hr">
    <div class="portal-breadcrumb"><span>{{ $portal['portalLabel'] }}</span><i>/</i><strong>Overview</strong></div>

    <section class="rd-hero">
        <div>
            <span class="portal-eyebrow">{{ $portal['eyebrow'] }}</span>
            <h1>{{ $portal['greeting'] }}, {{ $portal['name'] }}</h1>
            <p>{{ $portal['welcomeCopy'] }} Employee headcount, today's attendance, departments and leave decisions.</p>
        </div>
        <div class="rd-hero__actions">
            <button type="button" class="portal-primary-button" data-rd-open="rd-employee-dialog" @disabled(! ($dashboard['canInvite'] ?? false))><svg class="icon icon-sm"><use href="#icon-plus" /></svg>Add employee</button>
            <a class="portal-outline-button" href="{{ $portal['quickRoute'] }}"><svg class="icon icon-sm"><use href="#icon-users" /></svg>{{ $portal['quickLabel'] }}</a>
        </div>
    </section>

    <section class="portal-role-context">
        <span class="portal-role-context__icon"><svg class="icon icon-sm"><use href="#icon-users" /></svg></span>
        <span><small>People workspace</small><strong>{{ $portal['school'] }}</strong></span>
        <span class="portal-identity-status"><i></i>Authorized access</span>
    </section>

    @include('portal.partials.rd-metrics', ['metrics' => $dashboard['metrics'] ?? $portal['stats'], 'label' => 'People operations summary'])

    <section class="rd-grid-2">
        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">Needs a decision</span><h2>Leave queue</h2></div></div>
            <div class="rd-list">
                @forelse ($dashboard['leaveQueue'] ?? [] as $item)
                    <div class="rd-list-item">
                        <span class="portal-stat-icon portal-stat-icon--orange"><svg class="icon icon-sm"><use href="#icon-calendar" /></svg></span>
                        <span><strong>{{ $item['who'] }}</strong><small>{{ $item['type'] }} leave · {{ $item['dates'] }}</small><small>{{ $item['reason'] ?? '' }}</small></span>
                        @if (! empty($item['detailId']))<button type="button" class="portal-row-button" data-rd-detail="{{ $item['detailId'] }}" aria-haspopup="dialog">View</button>@endif
                        <button type="button" class="portal-primary-button" data-rd-set-dialog="rd-review-dialog" data-rd-leave-id="{{ $item['id'] ?? '' }}" data-rd-leave-who="{{ $item['who'] }}" @disabled(! ($dashboard['canReviewLeave'] ?? false))>Review</button>
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>No employee leave pending</strong><span>Staff leave requests awaiting a decision will appear here.</span></div>
                @endforelse
            </div>
        </article>

        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">Teams</span><h2>Departments</h2></div><a class="portal-text-button" href="{{ route('school-admin.operations.index', ['module' => 'hr']) }}">Employees <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a></div>
            <div class="rd-list">
                @forelse ($dashboard['departments'] ?? [] as $department)
                    <div class="rd-list-item">
                        <span class="portal-stat-icon portal-stat-icon--blue"><svg class="icon icon-sm"><use href="#icon-briefcase" /></svg></span>
                        <span><strong>{{ $department['name'] }}</strong></span>
                        <span class="rd-chip">{{ $department['members'] }} staff</span>
                        @if (! empty($department['detailId']))<button type="button" class="portal-row-button" data-rd-detail="{{ $department['detailId'] }}" aria-haspopup="dialog">View</button>@endif
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>No departments configured</strong><span>Departments created by the school office will appear here.</span></div>
                @endforelse
            </div>
        </article>
    </section>

    <article class="portal-panel">
        <div class="portal-section-heading"><div><span class="portal-eyebrow">Recent</span><h2>New joiners (last 90 days)</h2></div></div>
        @include('portal.partials.rd-activity', ['activity' => $dashboard['activity'] ?? [], 'emptyTitle' => 'No recent joiners', 'emptyCopy' => 'New employee accounts created in the last 90 days will appear here.'])
    </article>

    <dialog class="rd-dialog" id="rd-employee-dialog" aria-labelledby="rd-employee-title">
        <form class="rd-dialog__panel rd-form" method="post" action="{{ route('school-admin.users.store') }}">
            @csrf
            <input type="hidden" name="return_to" value="hr">
            <div class="rd-dialog__head">
                <div><span class="rd-dialog__eyebrow">People</span><h2 id="rd-employee-title">Add employee account</h2></div>
                <button type="button" class="rd-dialog__close" data-rd-close aria-label="Close"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
            </div>
            <div class="rd-form__grid">
                <label><span>Full name</span><input name="name" required maxlength="120" placeholder="Employee name"></label>
                <label><span>Email</span><input name="email" type="email" required maxlength="255" placeholder="name@school.edu"></label>
            </div>
            <label><span>Role</span>
                <select name="role" required>
                    <option value="teacher">Teacher</option>
                    <option value="principal">Principal</option>
                    <option value="accountant">Accountant</option>
                    <option value="hr">HR</option>
                    <option value="librarian">Librarian</option>
                    <option value="transport_manager">Transport manager</option>
                </select>
            </label>
            <div class="rd-form__grid">
                <label><span>Temporary password</span><input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
                <label><span>Confirm password</span><input name="password_confirmation" type="password" required minlength="10" autocomplete="new-password"></label>
            </div>
            <div class="rd-dialog__actions">
                <button type="button" class="portal-outline-button" data-rd-close>Cancel</button>
                <button type="submit" class="portal-primary-button"><svg class="icon icon-sm"><use href="#icon-plus" /></svg>Create account</button>
            </div>
            <p class="rd-form__hint">Password needs at least 10 characters with letters and numbers. Share the login details securely — the employee should change it after first sign-in.</p>
        </form>
    </dialog>

    @include('portal.partials.rd-leave-review-dialog')
</main>
