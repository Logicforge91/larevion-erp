const target = document.querySelector('[data-import-target]');
const destinations = [...document.querySelectorAll('[data-import-destination]')];
const moduleSelect = document.querySelector('[data-import-module]');
const screenSelect = document.querySelector('[data-import-screen]');
const fileInput = document.querySelector('[data-import-file]');
const fileName = document.querySelector('[data-import-file-name]');
const moduleOptions = document.querySelector('[data-import-upload-form]')
    ? JSON.parse(document.querySelector('[data-import-upload-form]').dataset.moduleOptions || '{}')
    : {};

const syncDestinations = () => {
    const workspaceTarget = target?.value === 'workspace_records';
    destinations.forEach((field) => {
        field.hidden = !workspaceTarget;
        const control = field.querySelector('select');
        if (control) control.required = workspaceTarget;
    });
};

const syncScreens = () => {
    if (!moduleSelect || !screenSelect) return;
    const current = screenSelect.value;
    screenSelect.innerHTML = '<option value="">Choose a screen</option>';
    Object.entries(moduleOptions[moduleSelect.value]?.screens || {}).forEach(([value, label]) => {
        const option = new Option(label, value, false, value === current);
        screenSelect.add(option);
    });
};

target?.addEventListener('change', syncDestinations);
moduleSelect?.addEventListener('change', syncScreens);
fileInput?.addEventListener('change', () => {
    fileName.textContent = fileInput.files?.[0]?.name || 'CSV, TXT, or XLSX · maximum 10 MB';
});
document.querySelector('[data-import-upload-form]')?.addEventListener('submit', (event) => {
    const submit = event.currentTarget.querySelector('[data-import-upload-submit]');
    if (submit) {
        submit.disabled = true;
        submit.textContent = 'Preparing preview…';
    }
});
document.querySelector('[data-import-queue-submit]')?.closest('form')?.addEventListener('submit', (event) => {
    const submit = event.currentTarget.querySelector('[data-import-queue-submit]');
    if (submit && event.submitter === submit) {
        submit.disabled = true;
        submit.textContent = 'Queueing…';
    }
});

syncDestinations();
syncScreens();

const taskReview = document.querySelector('[data-import-task-url]');
if (taskReview) {
    const poll = async () => {
        try {
            const response = await fetch(taskReview.dataset.importTaskUrl, { headers: { Accept: 'application/json' } });
            if (!response.ok) return;
            const payload = await response.json();
            const task = payload.data || payload;
            const status = taskReview.querySelector('[data-import-task-status]');
            if (status && task.status) {
                const label = status.querySelector('[data-ui-progress-label]');
                const value = status.querySelector('[data-ui-progress-value]');
                const message = status.querySelector('[data-ui-progress-message]');
                const fill = status.querySelector('[data-ui-progress-fill]');
                const progress = Math.max(0, Math.min(100, Number(task.progress) || 0));
                if (label) label.textContent = `Background task: ${task.status.charAt(0).toUpperCase()}${task.status.slice(1)}`;
                if (value) value.textContent = `${progress}%`;
                if (message) message.textContent = task.message || 'Processing…';
                if (fill) fill.style.width = `${progress}%`;
            }
            if (['completed', 'failed'].includes(task.status)) {
                window.location.href = taskReview.dataset.importReloadUrl;
                return;
            }
        } catch (error) {
            // The shared background-task panel remains the source of truth if polling is unavailable.
        }
        window.setTimeout(poll, 5000);
    };
    window.setTimeout(poll, 3000);
}
