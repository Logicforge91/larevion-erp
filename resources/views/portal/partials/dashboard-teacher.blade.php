<main class="portal-content rd-dashboard rd-dashboard--teacher" id="portal-main-content" tabindex="-1" data-role-dashboard="teacher">
    <div class="portal-breadcrumb"><span>{{ $portal['portalLabel'] }}</span><i>/</i><strong>Home</strong></div>

    <section class="rd-hero">
        <div>
            <span class="portal-eyebrow">{{ $portal['eyebrow'] }}</span>
            <h1>{{ $portal['greeting'] }}, {{ $portal['name'] }}</h1>
            <p>{{ $portal['welcomeCopy'] }} Your assigned classes, today's lessons and homework submissions are live from school records.</p>
        </div>
        <div class="rd-hero__actions">
            <button type="button" class="portal-primary-button" data-rd-open="rd-homework-dialog" @disabled(! ($dashboard['canCreateHomework'] ?? false) || empty($dashboard['contexts']))><svg class="icon icon-sm"><use href="#icon-plus" /></svg>Create homework</button>
            <a class="portal-outline-button" href="{{ route('teacher.screen', ['screen' => 'homework']) }}"><svg class="icon icon-sm"><use href="#icon-book" /></svg>Homework &amp; reviews</a>
        </div>
    </section>

    <section class="portal-teacher-identity">
        <span class="portal-teacher-identity__avatar">{{ $portal['initials'] }}</span>
        <span><small>Teaching today</small><strong>{{ $portal['child']['class'] }}</strong></span>
        <span class="portal-identity-status"><i></i>{{ count($dashboard['todayClasses'] ?? []) ? count($dashboard['todayClasses']).' published lessons today' : 'No published lessons today' }}</span>
    </section>

    @include('portal.partials.rd-metrics', ['metrics' => $dashboard['metrics'] ?? $portal['stats'], 'label' => 'Teacher summary'])

    <section class="rd-grid-2">
        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">{{ now()->format('l · d F') }}</span><h2>Today's classes</h2></div><a class="portal-text-button" href="{{ route('teacher.screen', ['screen' => 'timetable']) }}">Timetable <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a></div>
            <div class="rd-list">
                @forelse ($dashboard['todayClasses'] ?? [] as $class)
                    <div class="rd-list-item">
                        <span class="portal-class-time">{{ $class['time'] }}</span>
                        <span><strong>{{ $class['subject'] }}</strong><small>{{ $class['class'] }} · {{ $class['room'] }}</small></span>
                        <span class="portal-stat-icon portal-stat-icon--{{ $class['tone'] }}"><svg class="icon icon-sm"><use href="#icon-book" /></svg></span>
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>No classes scheduled today</strong><span>Published timetable entries for today will appear here.</span></div>
                @endforelse
            </div>
        </article>

        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">Your classes</span><h2>Assigned classes</h2></div><a class="portal-text-button" href="{{ route('teacher.screen', ['screen' => 'my-classes']) }}">My classes <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a></div>
            <div class="rd-list">
                @forelse ($dashboard['myClasses'] ?? [] as $class)
                    <div class="rd-list-item">
                        <span class="portal-stat-icon portal-stat-icon--{{ $class['tone'] }}"><svg class="icon icon-sm"><use href="#icon-school" /></svg></span>
                        <span><strong>{{ $class['name'] }}</strong><small>{{ $class['subjects'] }}</small></span>
                        <span class="rd-chip">{{ $class['students'] }} students</span>
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>No classes assigned yet</strong><span>Classes allocated to you by the school office will appear here.</span></div>
                @endforelse
            </div>
        </article>
    </section>

    <section class="rd-grid-2">
        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">Homework</span><h2>Recent assignments</h2></div><a class="portal-text-button" href="{{ route('teacher.screen', ['screen' => 'homework']) }}">Open homework <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a></div>
            @include('portal.partials.rd-activity', ['activity' => $dashboard['activity'] ?? [], 'emptyTitle' => 'No homework created yet', 'emptyCopy' => 'Assignments you create will appear here with submission counts.'])
        </article>

        <article class="portal-panel">
            <div class="portal-section-heading"><div><span class="portal-eyebrow">School notices</span><h2>Announcements</h2></div></div>
            @include('portal.partials.rd-activity', ['activity' => collect($dashboard['notices'] ?? [])->map(fn ($n) => ['title' => $n['title'], 'copy' => $n['copy'] ?? '', 'time' => $n['date'] ?? ($n['time'] ?? ''), 'icon' => 'bell', 'tone' => 'blue', 'detailId' => $n['detailId'] ?? null])->all(), 'emptyTitle' => 'No notices yet', 'emptyCopy' => 'School announcements will appear here.'])
        </article>
    </section>

    <dialog class="rd-dialog" id="rd-homework-dialog" aria-labelledby="rd-homework-title">
        <form class="rd-dialog__panel rd-form" method="post" data-rd-ajax="/api/v1/assignments" data-rd-mode="formdata" data-rd-success="Homework draft saved.">
            <div class="rd-dialog__head">
                <div><span class="rd-dialog__eyebrow">Homework</span><h2 id="rd-homework-title">Create homework</h2></div>
                <button type="button" class="rd-dialog__close" data-rd-close aria-label="Close"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
            </div>
            <div class="rd-form__error" data-rd-error hidden></div>
            <label><span>Assigned class and subject</span>
                <select name="context" data-rd-context required>
                    <option value="">Select an assigned subject</option>
                    @foreach ($dashboard['contexts'] ?? [] as $context)
                        <option value="{{ $context['value'] }}" data-academic-year="{{ $context['academic_year_id'] }}">{{ $context['label'] }}</option>
                    @endforeach
                </select>
            </label>
            <div class="rd-form__grid">
                <label><span>Title</span><input name="title" required maxlength="200" placeholder="Homework title"></label>
                <label><span>Due date</span><input name="due_at" type="datetime-local" required></label>
            </div>
            <label><span>Instructions</span><textarea name="instructions" rows="3" maxlength="20000" placeholder="Explain what students need to submit"></textarea></label>
            <div class="rd-form__grid">
                <label><span>Maximum marks</span><input name="max_marks" type="number" min="1" step="0.01"></label>
                <label><span>Assignment type</span><select name="assignment_type"><option value="homework">Homework</option><option value="project">Project</option><option value="classwork">Classwork</option></select></label>
            </div>
            <label><span>Study materials</span><input name="attachments[]" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip" multiple></label>
            <div class="rd-dialog__actions">
                <button type="button" class="portal-outline-button" data-rd-close>Cancel</button>
                <button type="submit" class="portal-primary-button"><svg class="icon icon-sm"><use href="#icon-check" /></svg>Save draft</button>
            </div>
            <p class="rd-form__hint">Saved as a draft — publish it from the Homework screen when students should see it.</p>
        </form>
    </dialog>
</main>
