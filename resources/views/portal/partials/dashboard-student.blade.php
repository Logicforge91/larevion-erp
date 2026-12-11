<main class="portal-content rd-dashboard rd-dashboard--student" id="portal-main-content" tabindex="-1" data-role-dashboard="student">
    <div class="portal-breadcrumb"><span>{{ $portal['portalLabel'] }}</span><i>/</i><strong>Home</strong></div>

    <section class="rd-hero">
        <div>
            <span class="portal-eyebrow">{{ $portal['eyebrow'] }}</span>
            <h1>{{ $portal['greeting'] }}</h1>
            <p class="portal-student-name">{{ $portal['name'] }}</p>
            <p>{{ $portal['welcomeCopy'] }}</p>
        </div>
        <div class="rd-hero__actions">
            <span class="rd-chip"><svg class="icon icon-sm"><use href="#icon-calendar" /></svg>{{ now()->format('l, d F') }}</span>
            <span class="rd-chip"><svg class="icon icon-sm"><use href="#icon-report" /></svg>Next exam: {{ $dashboard['nextExam']['name'] ?? '—' }} · {{ $dashboard['nextExam']['date'] ?? '' }}</span>
            <button type="button" class="portal-primary-button" data-rd-open="rd-submit-dialog" @disabled(empty($dashboard['pendingOptions']))><svg class="icon icon-sm"><use href="#icon-upload" /></svg>Submit homework</button>
        </div>
    </section>

    <section class="portal-student-identity">
        <span class="portal-student-identity__avatar">{{ $portal['initials'] }}</span>
        <span><small>Currently learning in</small><strong>{{ $portal['child']['class'] }}</strong></span>
        <span class="portal-identity-status"><i></i>{{ ($dashboard['averageProgress'] ?? 0) }}% average course progress</span>
    </section>

    @include('portal.partials.rd-metrics', ['metrics' => $dashboard['metrics'] ?? $portal['stats'], 'label' => 'Learning summary'])

    <section class="rd-grid-2">
        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">Keep going</span><h2>My courses</h2></div><a class="portal-text-button" href="{{ route('student.screen', ['screen' => 'courses']) }}">Learning hub <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a></div>
            <div class="rd-list">
                @forelse ($dashboard['courses'] ?? [] as $course)
                    <div class="rd-list-item">
                        <span class="portal-stat-icon portal-stat-icon--{{ $course['tone'] }}"><svg class="icon icon-sm"><use href="#icon-graduation" /></svg></span>
                        <span style="flex:1">
                            <strong>{{ $course['title'] }}</strong>
                            <small>{{ $course['completedLessons'] }} of {{ $course['lessons'] }} lessons complete</small>
                            <span class="rd-progress" style="margin-top:8px"><span style="width:{{ $course['progress'] }}%"></span></span>
                        </span>
                        <strong>{{ $course['progress'] }}%</strong>
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>No courses enrolled yet</strong><span>Courses your teachers publish for your class will appear here.</span></div>
                @endforelse
            </div>
        </article>

        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">To finish</span><h2>Homework due</h2></div><a class="portal-text-button" href="{{ route('student.screen', ['screen' => 'homework']) }}">All homework <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a></div>
            <div class="rd-list">
                @forelse ($dashboard['dueHomework'] ?? [] as $homework)
                    <div class="rd-list-item">
                        <span class="portal-stat-icon portal-stat-icon--orange"><svg class="icon icon-sm"><use href="#icon-book" /></svg></span>
                        <span><strong>{{ $homework['title'] }}</strong><small>{{ $homework['subject'] ?? '' }} · Due {{ $homework['due'] ?? '' }}</small></span>
                        @if (! empty($homework['detailId']))<button type="button" class="portal-row-button" data-rd-detail="{{ $homework['detailId'] }}" aria-haspopup="dialog">View</button>@endif
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>All caught up</strong><span>No pending homework right now. New assignments will appear here.</span></div>
                @endforelse
            </div>
        </article>
    </section>

    <section class="portal-section">
        <div class="portal-section-heading"><div><span class="portal-eyebrow">School updates</span><h2>Notices</h2></div><a class="portal-text-button" href="{{ route('student.screen', ['screen' => 'notifications']) }}">Notifications <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a></div>
        @include('portal.partials.rd-activity', ['activity' => $dashboard['activity'] ?? [], 'emptyTitle' => 'No notices yet', 'emptyCopy' => 'Announcements from your school will appear here.'])
    </section>

    <dialog class="rd-dialog" id="rd-submit-dialog" aria-labelledby="rd-submit-title">
        <form class="rd-dialog__panel rd-form" method="post" enctype="multipart/form-data" data-rd-ajax="/api/v1/assignments/{assignment_id}/submit" data-rd-mode="formdata" data-rd-success="Homework submitted. Well done!">
            <div class="rd-dialog__head">
                <div><span class="rd-dialog__eyebrow">Homework</span><h2 id="rd-submit-title">Submit homework</h2></div>
                <button type="button" class="rd-dialog__close" data-rd-close aria-label="Close"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
            </div>
            <div class="rd-form__error" data-rd-error hidden></div>
            <label><span>Assignment</span>
                <select name="assignment_id" required>
                    <option value="">Choose pending homework</option>
                    @foreach ($dashboard['pendingOptions'] ?? [] as $option)
                        <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                    @endforeach
                </select>
            </label>
            <label><span>Comment for your teacher</span><textarea name="content" rows="3" placeholder="Add a short note about your work (or attach files below)"></textarea></label>
            <label><span>Files</span><input name="attachments[]" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip" multiple></label>
            <div class="rd-dialog__actions">
                <button type="button" class="portal-outline-button" data-rd-close>Cancel</button>
                <button type="submit" class="portal-primary-button"><svg class="icon icon-sm"><use href="#icon-upload" /></svg>Submit assignment</button>
            </div>
            <p class="rd-form__hint">Add a comment or at least one file before submitting.</p>
        </form>
    </dialog>
</main>
