<main class="portal-content" id="portal-main-content" tabindex="-1">
    <div class="portal-breadcrumb"><a href="{{ route('teacher.portal') }}">Teacher Portal</a><i>/</i><strong>Homework</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Classroom assignments</span><h1>Homework</h1><p>{{ $screenMeta['description'] }}</p></div><button class="portal-primary-button" type="button" data-teacher-open-homework-form><svg class="icon icon-sm"><use href="#icon-plus"/></svg>Create homework</button></section>
    <section class="portal-panel" id="teacher-homework-form-panel" hidden><div class="portal-panel-heading"><div><span class="portal-eyebrow">New assignment</span><h2>Create homework</h2></div><button class="portal-row-button" type="button" data-teacher-close-homework-form>Close</button></div><form class="portal-form" data-teacher-homework-form enctype="multipart/form-data"><label><span>Assigned class and subject</span><select name="context" required><option value="">Select an assigned subject</option>@foreach ($data['contexts'] ?? [] as $context)<option value="{{ $context['class_id'] }}:{{ $context['subject_id'] }}" data-academic-year="{{ $context['academic_year_id'] }}">{{ $context['class'] }} · {{ $context['subject'] }}</option>@endforeach</select></label><div class="portal-form-grid"><label><span>Title</span><input name="title" required maxlength="200" placeholder="Homework title"></label><label><span>Due date</span><input name="due_at" type="datetime-local" required></label></div><label><span>Instructions</span><textarea name="instructions" rows="3" maxlength="20000" placeholder="Explain what students need to submit"></textarea></label><div class="portal-form-grid"><label><span>Maximum marks</span><input name="max_marks" type="number" min="1" step="0.01"></label><label><span>Assignment type</span><select name="assignment_type"><option value="homework">Homework</option><option value="project">Project</option><option value="classwork">Classwork</option></select></label></div><label><span>Study materials</span><input name="attachments[]" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip" multiple></label><div class="portal-inline-actions"><button class="portal-outline-button" type="button" data-teacher-close-homework-form>Cancel</button><button class="portal-primary-button" type="submit">Save draft <svg class="icon icon-sm"><use href="#icon-check"/></svg></button></div></form></section>
    @php($pendingAssignments = collect($data['assignments'])->filter(fn ($assignment) => ! in_array(strtolower($assignment['status'] ?? ''), ['evaluated', 'completed'], true))->count())
    <section class="portal-tab-list"><button class="is-active" type="button" data-portal-toast="All assignments selected">All assignments <b>{{ count($data['assignments']) }}</b></button><button type="button" data-portal-toast="Review pending selected">Review pending <b>{{ $pendingAssignments }}</b></button><button type="button" data-portal-toast="Evaluated selected">Evaluated</button></section>
    @php($classes = collect($data['assignments'])->pluck('class')->filter()->unique())
    <section class="portal-panel" id="teacher-homework-review-panel" hidden><div class="portal-panel-heading"><div><span class="portal-eyebrow">Submission review</span><h2 id="teacher-homework-review-title">Assignment submissions</h2></div><button class="portal-row-button" type="button" data-teacher-close-review>Close</button></div><div class="portal-assignment-list" id="teacher-homework-submissions"></div></section>
    <section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Assignments</span><h2>Homework workflow</h2></div><select class="portal-select"><option>All classes</option>@foreach ($classes as $class)<option>{{ $class }}</option>@endforeach</select></div><div class="portal-assignment-list portal-teacher-assignment-list">@forelse ($data['assignments'] as $assignment)<article><span class="portal-assignment-icon portal-stat-icon--{{ $assignment['tone'] }}"><svg class="icon icon-sm"><use href="#icon-book"/></svg></span><span><strong>{{ $assignment['title'] }}</strong><small>{{ $assignment['class'] }} · Due {{ $assignment['due'] }}</small></span><strong>{{ $assignment['submitted'] }}</strong><em class="portal-status portal-status--{{ $assignment['tone'] }}">{{ $assignment['status'] }}</em>@if (strtolower($assignment['status'] ?? '') === 'draft')<button class="portal-row-button" type="button" data-teacher-publish-assignment="{{ $assignment['id'] }}">Publish</button>@endif<button class="portal-row-button" type="button" data-teacher-review-assignment="{{ $assignment['id'] }}" data-teacher-review-title="{{ $assignment['title'] }}">Review <svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></button></article>@empty<div class="portal-empty-state"><strong>No homework records</strong><span>Create an assignment to start the review workflow.</span></div>@endforelse</div></section>
</main>
<script>
    (() => {
        const panel = document.querySelector('#teacher-homework-form-panel');
        const form = document.querySelector('[data-teacher-homework-form]');
        const open = document.querySelector('[data-teacher-open-homework-form]');
        const close = document.querySelectorAll('[data-teacher-close-homework-form]');
        const reviewPanel = document.querySelector('#teacher-homework-review-panel');
        const reviewTitle = document.querySelector('#teacher-homework-review-title');
        const submissionsPanel = document.querySelector('#teacher-homework-submissions');
        const apiToken = () => document.querySelector('meta[name="api-token"]')?.content;
        const apiHeaders = (json = true) => ({
            Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            ...(json ? { 'Content-Type': 'application/json' } : {}),
            ...(apiToken() ? { Authorization: 'Bearer ' + apiToken() } : {}),
        });
        const escapeHtml = (value) => String(value ?? '').replace(/[&<>\"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '\"': '&quot;', "'": '&#039;' })[character]);
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'portal-toast';
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2600);
        };
        open?.addEventListener('click', () => {
            if (panel) panel.hidden = false;
            form?.querySelector('select, input')?.focus();
        });
        close.forEach((button) => button.addEventListener('click', () => { if (panel) panel.hidden = true; }));
        document.querySelectorAll('[data-teacher-close-review]').forEach((button) => button.addEventListener('click', () => {
            if (reviewPanel) reviewPanel.hidden = true;
        }));
        const renderSubmissions = (assignment) => {
            if (!submissionsPanel) return;
            const submissions = assignment.submissions || [];
            if (!submissions.length) {
                submissionsPanel.innerHTML = '<div class="portal-empty-state"><strong>No submissions yet</strong><span>Student submissions will appear here after they submit their work.</span></div>';
                return;
            }
            submissionsPanel.innerHTML = submissions.map((submission) => {
                const evaluation = submission.evaluation || {};
                const studentName = submission.student?.full_name || [submission.student?.first_name, submission.student?.last_name].filter(Boolean).join(' ') || submission.student?.name || 'Student';
                return `<article class="portal-submission-review"><span><strong>${escapeHtml(studentName)}</strong><small>${escapeHtml(submission.status || 'Submitted')} · Attempt ${escapeHtml(submission.attempt || 1)}</small></span><form data-teacher-evaluation="${submission.id}"><div class="portal-form-grid"><label><span>Marks</span><input name="marks" type="number" min="0" max="${escapeHtml(assignment.max_marks || '')}" step="0.01" value="${escapeHtml(evaluation.marks || '')}" required></label><label><span>Feedback</span><input name="feedback" maxlength="10000" value="${escapeHtml(evaluation.feedback || '')}"></label></div><label class="portal-checkbox"><input name="publish_feedback" type="checkbox" ${evaluation.status === 'published' ? 'checked disabled' : ''}><span>Publish feedback</span></label><button class="portal-row-button" type="submit" ${evaluation.status === 'published' ? 'disabled' : ''}>${evaluation.status === 'published' ? 'Feedback published' : 'Save evaluation'}</button></form></article>`;
            }).join('');
            submissionsPanel.querySelectorAll('[data-teacher-evaluation]').forEach((evaluationForm) => evaluationForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                const submit = evaluationForm.querySelector('[type="submit"]');
                submit.disabled = true;
                try {
                    const response = await fetch('/api/v1/submissions/' + evaluationForm.dataset.teacherEvaluation + '/evaluation', {
                        method: 'PATCH',
                        credentials: 'same-origin',
                        headers: apiHeaders(),
                        body: JSON.stringify({
                            marks: Number(evaluationForm.elements.marks.value),
                            feedback: evaluationForm.elements.feedback.value || null,
                            publish_feedback: evaluationForm.elements.publish_feedback.checked,
                        }),
                    });
                    const result = await response.json().catch(() => ({}));
                    if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Unable to save evaluation.');
                    toast('Evaluation saved.');
                    await openReview(assignment.id, assignment.title);
                } catch (error) {
                    toast(error.message);
                    submit.disabled = false;
                }
            }));
        };
        const openReview = async (assignmentId, title) => {
            if (!reviewPanel || !submissionsPanel) return;
            reviewPanel.hidden = false;
            reviewTitle.textContent = title || 'Assignment submissions';
            submissionsPanel.innerHTML = '<div class="portal-empty-state"><strong>Loading submissions…</strong></div>';
            try {
                const response = await fetch('/api/v1/assignments/' + assignmentId, { credentials: 'same-origin', headers: apiHeaders() });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(result.message || 'Unable to load submissions.');
                renderSubmissions(result.data || {});
            } catch (error) {
                submissionsPanel.innerHTML = `<div class="portal-empty-state"><strong>${escapeHtml(error.message)}</strong></div>`;
            }
        };
        document.querySelectorAll('[data-teacher-review-assignment]').forEach((button) => button.addEventListener('click', () => openReview(button.dataset.teacherReviewAssignment, button.dataset.teacherReviewTitle)));
        document.querySelectorAll('[data-teacher-publish-assignment]').forEach((button) => button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                const response = await fetch('/api/v1/assignments/' + button.dataset.teacherPublishAssignment + '/publish', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: apiHeaders(),
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Unable to publish homework.');
                toast('Homework published and notifications queued.');
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                toast(error.message);
                button.disabled = false;
            }
        }));
        form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submit = form.querySelector('[type="submit"]');
            const context = form.elements.context.value.split(':');
            const selected = form.elements.context.selectedOptions[0];
            if (context.length !== 2 || !selected?.dataset.academicYear) {
                toast('Select an assigned class and subject.');
                return;
            }
            const payload = new FormData(form);
            payload.delete('context');
            payload.append('academic_year_id', selected.dataset.academicYear);
            payload.append('academic_class_id', context[0]);
            payload.append('subject_id', context[1]);
            submit.disabled = true;
            try {
                const response = await fetch('/api/v1/assignments', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: apiHeaders(false),
                    body: payload,
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Unable to save homework.');
                toast('Homework draft saved.');
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                toast(error.message);
                submit.disabled = false;
            }
        });
    })();
</script>
