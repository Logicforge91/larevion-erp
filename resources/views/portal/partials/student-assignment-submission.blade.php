<main class="portal-content" id="portal-main-content" tabindex="-1">
    @php($assignment = $data['assignment'])
    @php($canSubmit = filled($assignment['id']) && ! in_array($assignment['status'], ['Evaluated', 'Completed'], true))
    <div class="portal-breadcrumb"><a href="{{ route('student.portal') }}">Student Portal</a><i>/</i><a href="{{ route('student.screen', ['screen' => 'homework']) }}">Homework</a><i>/</i><strong>Assignment submission</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">{{ $assignment['subject'] }} · Assignment</span><h1>{{ $assignment['title'] }}</h1><p>{{ $screenMeta['description'] }}</p></div><span class="portal-due-chip"><strong>Due {{ $assignment['due'] }}</strong><small>{{ $assignment['status'] }}</small></span></section>
    <section class="portal-detail-grid"><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Assignment brief</span><h2>Instructions</h2></div><span class="portal-status portal-status--{{ $canSubmit ? 'warning' : 'approved' }}">{{ $assignment['status'] }}</span></div><p class="portal-long-copy">{{ $assignment['instructions'] }}</p>@if (! empty($assignment['materials']))<div class="portal-upload-list">@foreach ($assignment['materials'] as $material)<div><span class="portal-document-icon"><svg class="icon icon-sm"><use href="#icon-report"/></svg></span><span><strong>{{ $material['name'] }}</strong><small>{{ $material['size'] }} · {{ $material['status'] }}</small></span></div>@endforeach</div>@endif@if (! empty($assignment['feedback']))<div class="portal-submission-note"><svg class="icon icon-sm"><use href="#icon-check"/></svg><span><strong>Teacher feedback:</strong> {{ $assignment['feedback'] }}</span></div>@endif<div class="portal-submission-note"><svg class="icon icon-sm"><use href="#icon-info"/></svg><span>Accepted files: PDF, DOCX, JPG or PNG · Maximum 10 MB per file</span></div></article><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Submission checklist</span><h2>Ready to submit?</h2></div></div><div class="portal-check-list"><span><i></i>Review your files</span><span><i></i>Add any notes for your teacher</span><span><i></i>Confirm submission before the deadline</span></div></article></section>
    <section class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Upload work</span><h2>Files and notes</h2></div><button class="portal-text-button" type="button" data-student-add-file @disabled(! $canSubmit)><svg class="icon icon-sm"><use href="#icon-plus"/></svg>Add file</button></div><form data-student-submission data-assignment-id="{{ $assignment['id'] }}" enctype="multipart/form-data"><input type="file" name="attachments[]" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip" multiple hidden data-student-file-input @disabled(! $canSubmit)><div class="portal-upload-drop" data-student-file-drop role="button" tabindex="0" aria-disabled="{{ $canSubmit ? 'false' : 'true' }}"><span><svg class="icon"><use href="#icon-upload"/></svg></span><strong>Drop files here or choose from your device</strong><small>Upload your completed assignment and supporting images.</small><button class="portal-outline-button" type="button" data-student-add-file @disabled(! $canSubmit)>Choose files</button></div><div class="portal-upload-list" data-student-file-list>@foreach ($data['files'] as $file)<div><span class="portal-document-icon"><svg class="icon icon-sm"><use href="#icon-report"/></svg></span><span><strong>{{ $file['name'] }}</strong><small>{{ $file['size'] }} · {{ $file['status'] }}</small></span></div>@endforeach</div><label class="portal-form portal-submission-comment"><span>Comment for your teacher</span><textarea name="content" rows="3" placeholder="Add a note about your submission" @disabled(! $canSubmit)>{{ $assignment['comment'] }}</textarea></label><div class="portal-form-actions"><a class="portal-outline-button" href="{{ route('student.screen', ['screen' => 'homework']) }}">Back to homework</a><button class="portal-primary-button" type="submit" @disabled(! $canSubmit)>{{ $canSubmit ? 'Submit assignment' : 'Submission complete' }} <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button></div><p class="portal-form-error" data-student-submission-error role="alert" hidden></p></form></section>
</main>
<script>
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
                window.location.assign(`{{ route('student.screen', ['screen' => 'homework']) }}`);
            } catch (submissionError) {
                if (error) { error.textContent = submissionError.message; error.hidden = false; }
                submit.disabled = false;
            }
        });
    })();
</script>
