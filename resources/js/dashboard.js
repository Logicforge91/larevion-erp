document.getElementById('leave-request')?.addEventListener('submit', async function (event) {
        event.preventDefault();
        const button = this.querySelector('button');
        const status = this.querySelector('[role="status"]');
        if (button.disabled) return;
        button.disabled = true;
        try {
            const headers = {Accept: 'application/json'};
            const token = document.querySelector('meta[name="api-token"]').content;
            if (token) headers.Authorization = 'Bearer ' + token;
            const response = await fetch(this.action, {method: 'POST', headers, body: new FormData(this)});
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Request failed.');
            this.reset();
            window.location.reload();
        } catch (error) {
            status.textContent = error.message;
            button.disabled = false;
        }
    });

(() => {
        const form = document.querySelector('[data-student-submission]');
        const fileInput = form?.querySelector('[data-student-file-input]');
        const fileDrop = form?.querySelector('[data-student-file-drop]');
        const fileList = form?.querySelector('[data-student-file-list]');
        const error = form?.querySelector('[data-student-submission-error]');
        const apiToken = () => document.querySelector('meta[name="api-token"]')?.content;
        const headers = () => ({ Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', ...(apiToken() ? { Authorization: `Bearer ${apiToken()}` } : {}) });
        const formatSize = (size) => `${(size / 1024).toFixed(1)} KB`;
        const renderFiles = () => {
            if (!fileList || !fileInput) return;
            fileList.innerHTML = [...fileInput.files].map((file) => `<div><span class="portal-document-icon"><svg class="icon icon-sm"><use href="#icon-report"/></svg></span><span><strong>${file.name.replace(/[&<>\"']/g, '')}</strong><small>${formatSize(file.size)} · Ready</small></span></div>`).join('');
        };
        document.querySelectorAll('[data-student-add-file]').forEach((button) => button.addEventListener('click', () => fileInput?.click()));
        fileDrop?.addEventListener('click', (event) => { if (!event.target.closest('button')) fileInput?.click(); });
        fileDrop?.addEventListener('keydown', (event) => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); fileInput?.click(); } });
        fileInput?.addEventListener('change', renderFiles);
        form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!fileInput || !form.dataset.assignmentId || !form.reportValidity()) return;
            if (!form.elements.content.value.trim() && !fileInput.files.length) {
                if (error) { error.textContent = 'Add a note or at least one file before submitting.'; error.hidden = false; }
                return;
            }
            const submit = form.querySelector('[type="submit"]');
            submit.disabled = true;
            if (error) error.hidden = true;
            const payload = new FormData(form);
            try {
                const response = await fetch(`/api/v1/assignments/${form.dataset.assignmentId}/submit`, { method: 'POST', credentials: 'same-origin', headers: headers(), body: payload });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Unable to submit assignment.');
                window.location.assign(`window.__studentHomeworkUrl`);
            } catch (submissionError) {
                if (error) { error.textContent = submissionError.message; error.hidden = false; }
                submit.disabled = false;
            }
        });
    })();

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
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);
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
                submissionsPanel.innerHTML = '<div class="ui-state ui-state--empty ui-empty-state" role="status" aria-live="polite" data-ui-state="empty"><span class="ui-empty-state__icon" aria-hidden="true"><svg class="icon"><use href="#icon-inbox"/></svg></span><strong>No submissions yet</strong><p>Student submissions will appear here after they submit their work.</p></div>';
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
                    toast('Evaluation saved.', 'success');
                    await openReview(assignment.id, assignment.title);
                } catch (error) {
                    toast(error.message, 'error');
                    submit.disabled = false;
                }
            }));
        };
        const openReview = async (assignmentId, title) => {
            if (!reviewPanel || !submissionsPanel) return;
            reviewPanel.hidden = false;
            reviewTitle.textContent = title || 'Assignment submissions';
            submissionsPanel.innerHTML = '<div class="ui-state ui-state--loading ui-loading-state ui-loading-state--card" role="status" aria-live="polite" aria-busy="true" aria-label="Loading submissions" data-ui-state="loading"><span class="sr-only">Loading submissions…</span><p class="ui-loading-state__message">Loading submissions…</p><span class="ui-skeleton" style="height:22px;width:92%" aria-hidden="true"></span><span class="ui-skeleton" style="height:16px;width:78%" aria-hidden="true"></span><span class="ui-skeleton" style="height:16px;width:64%" aria-hidden="true"></span></div>';
            try {
                const response = await fetch('/api/v1/assignments/' + assignmentId, { credentials: 'same-origin', headers: apiHeaders() });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(result.message || 'Unable to load submissions.');
                renderSubmissions(result.data || {});
            } catch (error) {
                submissionsPanel.innerHTML = `<div class="ui-state ui-state--error ui-error-state" role="alert" aria-live="assertive" data-ui-state="error"><span class="ui-error-state__icon" aria-hidden="true"><svg class="icon"><use href="#icon-alert-circle"/></svg></span><strong>Unable to load submissions</strong><p>${escapeHtml(error.message)}</p><button class="ui-button ui-button--outline ui-button--sm" type="button" data-ui-retry data-ui-retry-mode="event" data-ui-retry-target="teacher-homework-submissions">Try again</button></div>`;
                submissionsPanel.querySelector('[data-ui-retry]')?.addEventListener('click', () => openReview(assignmentId, title), { once: true });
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
                toast('Homework published and notifications queued.', 'success');
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                toast(error.message, 'error');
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
                toast('Homework draft saved.', 'success');
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                toast(error.message, 'error');
                submit.disabled = false;
            }
        });
    })();

(() => {
        const panel = document.querySelector('#teacher-plan-form-panel');
        const form = document.querySelector('[data-teacher-plan-form]');
        const open = document.querySelector('[data-teacher-open-plan-form]');
        const close = document.querySelectorAll('[data-teacher-close-plan-form]');
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);
        open?.addEventListener('click', () => { if (panel) panel.hidden = false; form?.querySelector('select, input')?.focus(); });
        close.forEach((button) => button.addEventListener('click', () => { if (panel) panel.hidden = true; }));
        form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submit = form.querySelector('[type="submit"]');
            const context = form.elements.context.value.split(':');
            const selected = form.elements.context.selectedOptions[0];
            if (context.length !== 2 || !selected?.dataset.academicYear) {
                toast('Select an assigned class and subject.');
                return;
            }
            const payload = {
                academic_year_id: Number(selected.dataset.academicYear),
                academic_class_id: Number(context[0]),
                subject_id: Number(context[1]),
                title: form.elements.title.value,
                plan_date: form.elements.plan_date.value,
                objectives: form.elements.objectives.value || null,
                activities: form.elements.activities.value || null,
                status: 'draft',
            };
            submit.disabled = true;
            try {
                const token = document.querySelector('meta[name="api-token"]')?.content;
                const response = await fetch('/api/v1/lesson-plans', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(token ? { Authorization: 'Bearer ' + token } : {}) },
                    body: JSON.stringify(payload),
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Unable to save lesson plan.');
                toast('Lesson plan saved.', 'success');
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                toast(error.message, 'error');
                submit.disabled = false;
            }
        });
    })();
