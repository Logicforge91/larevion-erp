import '../css/workspace-feedback.css';
import './components/workspace-theme';
import { showToast, toastResponse } from './workspace-toasts';
import { readApiResponse } from './api-errors';
import { apiGet, apiRequest, debounce, invalidateApiCache } from './api-client';
import { initPortalExperience } from './features/portal-experience.js';
import { initPublicNavigation } from './features/public-navigation.js';

const createFeedbackLayer = () => {
    const layer = document.createElement('div');
    layer.className = 'ui-feedback-layer';
    layer.innerHTML = `
        <div class="ui-global-dialog" data-global-dialog aria-hidden="true" inert>
            <div class="ui-global-dialog__backdrop" data-dialog-cancel></div>
            <section class="ui-global-dialog__panel" role="alertdialog" aria-modal="true" aria-labelledby="global-dialog-title" aria-describedby="global-dialog-copy">
                <span class="ui-global-dialog__icon" data-dialog-icon aria-hidden="true">!</span>
                <div class="ui-global-dialog__content">
                    <span class="ui-global-dialog__eyebrow">Please confirm</span>
                    <h2 id="global-dialog-title" data-dialog-title>Continue with this action?</h2>
                    <p id="global-dialog-copy" data-dialog-copy></p>
                </div>
                <div class="ui-global-dialog__actions">
                    <button class="ui-button ui-button--outline" type="button" data-dialog-cancel>Cancel</button>
                    <button class="ui-button ui-button--primary" type="button" data-dialog-accept>Continue</button>
                </div>
            </section>
        </div>
        <div class="ui-global-dialog" data-global-form-dialog aria-hidden="true" inert>
            <div class="ui-global-dialog__backdrop" data-form-cancel></div>
            <section class="ui-global-dialog__panel ui-global-dialog__panel--form" role="dialog" aria-modal="true" aria-labelledby="global-form-title">
                <div class="ui-global-dialog__content">
                    <span class="ui-global-dialog__eyebrow">Quick edit</span>
                    <h2 id="global-form-title" data-form-title>Edit details</h2>
                    <p data-form-copy></p>
                </div>
                <form class="ui-global-dialog__form" data-global-form>
                    <div class="ui-global-dialog__fields" data-form-fields></div>
                    <div class="ui-global-dialog__actions">
                        <button class="ui-button ui-button--outline" type="button" data-form-cancel>Cancel</button>
                        <button class="ui-button ui-button--primary" type="submit" data-form-accept>Save changes</button>
                    </div>
                </form>
            </section>
        </div>
    `;
    document.body.append(layer);

    const dialog = layer.querySelector('[data-global-dialog]');
    const title = layer.querySelector('[data-dialog-title]');
    const copy = layer.querySelector('[data-dialog-copy]');
    const acceptButton = layer.querySelector('[data-dialog-accept]');
    const formDialog = layer.querySelector('[data-global-form-dialog]');
    const globalForm = layer.querySelector('[data-global-form]');
    const formFields = layer.querySelector('[data-form-fields]');
    const formTitle = layer.querySelector('[data-form-title]');
    const formCopy = layer.querySelector('[data-form-copy]');
    const formAccept = layer.querySelector('[data-form-accept]');
    let resolver = null;
    let formResolver = null;
    let previousFocus = null;

    const close = (result) => {
        dialog.classList.remove('is-open');
        dialog.setAttribute('aria-hidden', 'true');
        dialog.setAttribute('inert', '');
        document.body.classList.remove('modal-open');
        previousFocus?.focus();
        resolver?.(result);
        resolver = null;
    };

    layer.querySelectorAll('[data-dialog-cancel]').forEach((button) => button.addEventListener('click', () => close(false)));
    acceptButton.addEventListener('click', () => close(true));
    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close(false);
            return;
        }

        if (event.key === 'Tab') {
            const focusable = [...dialog.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')];
            const first = focusable.at(0);
            const last = focusable.at(-1);
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last?.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first?.focus();
            }
        }
    });

    const closeForm = (result) => {
        formDialog.classList.remove('is-open');
        formDialog.setAttribute('aria-hidden', 'true');
        formDialog.setAttribute('inert', '');
        document.body.classList.remove('modal-open');
        previousFocus?.focus();
        formResolver?.(result);
        formResolver = null;
    };

    layer.querySelectorAll('[data-form-cancel]').forEach((button) => button.addEventListener('click', () => closeForm(null)));
    globalForm.addEventListener('submit', (event) => {
        event.preventDefault();
        if (!globalForm.reportValidity()) {
            return;
        }
        closeForm(Object.fromEntries(new FormData(globalForm)));
    });
    formDialog.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeForm(null);
            return;
        }

        if (event.key === 'Tab') {
            const focusable = [...formDialog.querySelectorAll('button:not([disabled]), input:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')];
            const first = focusable.at(0);
            const last = focusable.at(-1);
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last?.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first?.focus();
            }
        }
    });

    return {
        confirm: ({ heading = 'Continue with this action?', message, action = 'Continue', danger = false }) => new Promise((resolve) => {
            previousFocus = document.activeElement;
            resolver = resolve;
            title.textContent = heading;
            copy.textContent = message;
            acceptButton.textContent = action;
            acceptButton.className = `ui-button ui-button--${danger ? 'danger' : 'primary'}`;
            dialog.classList.add('is-open');
            dialog.setAttribute('aria-hidden', 'false');
            dialog.removeAttribute('inert');
            document.body.classList.add('modal-open');
            acceptButton.focus();
        }),
        form: ({ heading = 'Edit details', message = '', action = 'Save changes', fields = [] }) => new Promise((resolve) => {
            previousFocus = document.activeElement;
            formResolver = resolve;
            formTitle.textContent = heading;
            formCopy.textContent = message;
            formCopy.hidden = !message;
            formAccept.textContent = action;
            formFields.replaceChildren(...fields.map((field) => {
                const label = document.createElement('label');
                label.className = 'ui-global-dialog__field';
                const caption = document.createElement('span');
                caption.textContent = field.label;
                const input = document.createElement(field.type === 'textarea' ? 'textarea' : 'input');
                input.name = field.name;
                input.value = field.value ?? '';
                input.required = field.required !== false;
                if (field.type && field.type !== 'textarea') input.type = field.type;
                if (field.min !== undefined) input.min = field.min;
                if (field.max !== undefined) input.max = field.max;
                if (field.step !== undefined) input.step = field.step;
                label.append(caption, input);
                return label;
            }));
            formDialog.classList.add('is-open');
            formDialog.setAttribute('aria-hidden', 'false');
            formDialog.removeAttribute('inert');
            document.body.classList.add('modal-open');
            formFields.querySelector('input, textarea')?.focus();
        }),
        toast: showToast,
        toastResponse,
        readApiResponse,
        debounce,
    };
};

const feedback = createFeedbackLayer();
window.EdunexaUI = feedback;
window.EdunexaApi = { get: apiGet, request: apiRequest, invalidate: invalidateApiCache, debounce };

const draftStoragePrefix = 'edunexa-form-draft:v1:';
const draftFieldTypes = new Set(['submit', 'button', 'reset', 'file', 'password', 'hidden']);

const draftKeyFor = (form) => {
    const explicitKey = form.dataset.draftKey
        || (form.hasAttribute('data-admission-wizard') ? 'admission-application' : null)
        || (form.hasAttribute('data-teacher-plan-form') ? 'teacher-lesson-plan' : null)
        || (form.hasAttribute('data-teacher-homework-form') ? 'teacher-homework' : null);
    if (explicitKey) return explicitKey;

    const workspace = document.body?.dataset.exWorkspaceKey || 'workspace';
    const school = document.body?.dataset.schoolId || 'all-schools';

    return `${workspace}:${school}:${window.location.pathname}:${form.action || 'form'}`;
};

const draftStorageKeyFor = (form) => `${draftStoragePrefix}${draftKeyFor(form)}`;

const readDraftFields = (form) => {
    const fields = {};
    [...form.elements].forEach((field) => {
        if (!(field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement)
            || !field.name
            || field.disabled
            || draftFieldTypes.has(field.type)) {
            return;
        }

        if ((field.type === 'checkbox' || field.type === 'radio') && !field.checked) return;
        const value = field.value;
        if (Object.hasOwn(fields, field.name)) {
            fields[field.name] = Array.isArray(fields[field.name]) ? [...fields[field.name], value] : [fields[field.name], value];
        } else {
            fields[field.name] = value;
        }
    });

    return fields;
};

const restoreDraftFields = (form, fields) => {
    Object.entries(fields || {}).forEach(([name, rawValue]) => {
        const values = Array.isArray(rawValue) ? rawValue.map(String) : [String(rawValue ?? '')];
        const controls = [...form.querySelectorAll(`[name="${CSS.escape(name)}"]`)].filter((field) => !draftFieldTypes.has(field.type));
        controls.forEach((field) => {
            if (field.type === 'checkbox' || field.type === 'radio') {
                field.checked = values.includes(field.value);
            } else if (field instanceof HTMLSelectElement && field.multiple) {
                [...field.options].forEach((option) => { option.selected = values.includes(option.value); });
            } else if (field === controls[0]) {
                field.value = values[0];
            }
        });
    });
};

const initDraftAutosave = () => {
    document.querySelectorAll('form[data-draft-form], form[data-unsaved-form], form[data-admission-wizard], form[data-teacher-plan-form], form[data-teacher-homework-form], form[data-branding-form], form.operations-settings-form, form.operations-form').forEach((form) => {
        if (form.dataset.draftReady === 'true') return;
        form.dataset.draftReady = 'true';
        const storageKey = draftStorageKeyFor(form);
        const status = form.querySelector('[data-draft-status]') || (() => {
            const target = form.querySelector('.operations-form-footer, .portal-inline-actions, .module-form-actions');
            if (!target) return null;
            const node = document.createElement('span');
            node.className = 'ui-draft-status';
            node.setAttribute('aria-live', 'polite');
            target.prepend(node);
            return node;
        })();
        let saveTimer;

        const setStatus = (message) => {
            if (status) status.textContent = message;
        };
        const save = () => {
            const fields = readDraftFields(form);
            try {
                localStorage.setItem(storageKey, JSON.stringify({ fields, savedAt: Date.now() }));
                setStatus('Draft saved just now');
                form.dataset.draftDirty = 'false';
            } catch {
                setStatus('Draft could not be saved in this browser');
            }
        };
        const remove = () => {
            try { localStorage.removeItem(storageKey); } catch { /* Storage may be disabled. */ }
            setStatus('Draft cleared');
            form.dataset.draftDirty = 'false';
        };

        try {
            const saved = JSON.parse(localStorage.getItem(storageKey) || 'null');
            if (saved?.fields && Number(saved.savedAt) > Date.now() - (30 * 24 * 60 * 60 * 1000)) {
                restoreDraftFields(form, saved.fields);
                setStatus(`Draft restored · ${new Date(saved.savedAt).toLocaleString()}`);
                form.dispatchEvent(new CustomEvent('draft:restored', { bubbles: true }));
            } else if (saved) {
                localStorage.removeItem(storageKey);
            }
        } catch {
            setStatus('Draft storage is unavailable');
        }

        const queueSave = () => {
            form.dataset.draftDirty = 'true';
            setStatus('Saving draft…');
            clearTimeout(saveTimer);
            saveTimer = window.setTimeout(save, 900);
        };
        form.addEventListener('input', queueSave);
        form.addEventListener('change', queueSave);
        form.addEventListener('submit', remove, { capture: true });
        form.querySelectorAll('[data-draft-save]').forEach((button) => button.addEventListener('click', save));
        form.querySelectorAll('[data-draft-discard]').forEach((button) => button.addEventListener('click', remove));
    });
};

initDraftAutosave();

const humanizeControlName = (value) => String(value || '')
    .replace(/\[\]$/, '')
    .replace(/[_-]+/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()
    .replace(/\b\w/g, (letter) => letter.toUpperCase());

const initAccessibilityEnhancements = () => {
    document.querySelectorAll('input, select, textarea').forEach((control) => {
        if (control.type === 'hidden' || control.hasAttribute('aria-label') || control.hasAttribute('aria-labelledby') || control.labels?.length) {
            return;
        }

        const filterName = control.dataset.admissionFilter || control.dataset.academicFilter || control.dataset.attendanceFilter;
        const label = control.type === 'search' || control.hasAttribute('data-admission-search') || control.hasAttribute('data-academic-search') || control.hasAttribute('data-attendance-search')
            ? 'Search'
            : filterName
                ? `Filter by ${humanizeControlName(filterName).toLowerCase()}`
                : control.type === 'file'
                    ? `Upload ${humanizeControlName(control.name) || 'file'}`
                    : humanizeControlName(control.name) || 'Form field';

        control.setAttribute('aria-label', label);
    });

    document.querySelectorAll('svg').forEach((icon) => {
        if (!icon.hasAttribute('aria-hidden') && !icon.hasAttribute('aria-label') && !icon.hasAttribute('role') && !icon.querySelector('title')) {
            icon.setAttribute('aria-hidden', 'true');
        }
    });

    document.querySelectorAll('button, a').forEach((control) => {
        if (control.textContent?.trim() || control.hasAttribute('aria-label') || control.hasAttribute('aria-labelledby')) return;
        const fallbackLabel = control.dataset.label || control.getAttribute('title') || (control.hasAttribute('data-ui-retry') ? 'Retry' : null);
        if (fallbackLabel) control.setAttribute('aria-label', fallbackLabel);
    });

    document.querySelectorAll('table').forEach((table) => {
        table.querySelectorAll('thead th').forEach((header) => {
            if (!header.hasAttribute('scope')) header.setAttribute('scope', 'col');
        });
        table.querySelectorAll('tbody tr > th').forEach((header) => {
            if (!header.hasAttribute('scope')) header.setAttribute('scope', 'row');
        });

        const wrapper = table.closest('[class*="table-wrap"], .table-responsive');
        if (!wrapper || wrapper.hasAttribute('aria-label') || wrapper.hasAttribute('aria-labelledby')) return;

        const heading = wrapper.closest('section, article, .module-card, .ui-card')?.querySelector('h1, h2, h3, h4');
        wrapper.setAttribute('role', 'region');
        wrapper.setAttribute('tabindex', '0');
        wrapper.setAttribute('aria-label', heading?.textContent?.trim() ? `${heading.textContent.trim()} table` : 'Data table');
    });

    document.addEventListener('invalid', (event) => {
        const control = event.target;
        if (control instanceof HTMLInputElement || control instanceof HTMLSelectElement || control instanceof HTMLTextAreaElement) {
            control.setAttribute('aria-invalid', 'true');
        }
    }, true);

    document.addEventListener('input', (event) => {
        const control = event.target;
        if (control instanceof HTMLInputElement || control instanceof HTMLSelectElement || control instanceof HTMLTextAreaElement) {
            if (control.validity.valid) control.removeAttribute('aria-invalid');
        }
    });
};

initAccessibilityEnhancements();

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const retryButton = event.target.closest('[data-ui-retry]');
    if (!(retryButton instanceof HTMLButtonElement) || retryButton.disabled) {
        return;
    }

    const state = retryButton.closest('[data-ui-state]');
    const retryEvent = new CustomEvent('ui:retry', {
        bubbles: true,
        cancelable: true,
        detail: {
            button: retryButton,
            state,
            target: retryButton.dataset.uiRetryTarget || null,
        },
    });

    if (!retryButton.dispatchEvent(retryEvent)) {
        return;
    }

    const retryMode = retryButton.dataset.uiRetryMode || 'reload';
    if (retryMode === 'event') {
        return;
    }

    const label = retryButton.dataset.uiRetryLoadingLabel || 'Retrying…';
    retryButton.disabled = true;
    retryButton.setAttribute('aria-busy', 'true');
    retryButton.replaceChildren();
    const spinner = document.createElement('span');
    spinner.className = 'ui-spinner';
    spinner.setAttribute('aria-hidden', 'true');
    const labelNode = document.createElement('span');
    labelNode.textContent = label;
    retryButton.append(spinner, labelNode);

    if (retryButton.dataset.uiRetryUrl) {
        window.location.assign(retryButton.dataset.uiRetryUrl);
        return;
    }

    window.location.reload();
});

initPortalExperience();
initPublicNavigation();

const displayedFlashes = new Set();
document.querySelectorAll('[data-flash-toast]').forEach((notice) => {
    const message = notice.dataset.flashMessage || notice.textContent.trim();
    const type = notice.dataset.flashToast;
    const key = JSON.stringify([type, message]);
    if (message && !displayedFlashes.has(key)) {
        displayedFlashes.add(key);
        feedback.toast(message, type);
    }
});

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        if (form.dataset.confirmed === 'true') {
            return;
        }

        event.preventDefault();
        const confirmed = await feedback.confirm({
            heading: form.dataset.confirmTitle || 'Are you sure?',
            message: form.dataset.confirm || 'Continue with this workspace change?',
            action: form.dataset.confirmAction || 'Continue',
            danger: form.dataset.confirmDanger === 'true',
        });

        if (confirmed) {
            form.dataset.confirmed = 'true';
            form.requestSubmit(event.submitter || undefined);
        }
    });
});

const submittingForms = new Map();
window.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
        return;
    }

    const method = event.submitter?.getAttribute('formmethod') || form.method;
    if (method.toLowerCase() !== 'post') {
        return;
    }
    if (submittingForms.has(form)) {
        event.preventDefault();
        return;
    }

    const buttons = Array.from(form.elements).filter((element) =>
        /^(submit|image)$/.test(element.type) && !element.disabled
    );
    submittingForms.set(form, buttons);
    form.setAttribute('aria-busy', 'true');
    // Disable after native form data is collected, including the submitter's name and value.
    window.setTimeout(() => {
        if (submittingForms.has(form)) {
            buttons.forEach((button) => { button.disabled = true; });
        }
    }, 0);
});

window.addEventListener('pageshow', () => {
    submittingForms.forEach((buttons, form) => {
        buttons.forEach((button) => { button.disabled = false; });
        form.removeAttribute('aria-busy');
    });
    submittingForms.clear();
});

document.querySelectorAll('form[data-tenant-switch]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const token = form.querySelector('input[name="_token"]')?.value;
        const tenantId = form.querySelector('select[name="tenant_id"]')?.value;
        const button = form.querySelector('button[type="submit"]');
        if (!token || !tenantId || !button) {
            return;
        }

        button.disabled = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ tenant_id: Number(tenantId) }),
            });
            if (await feedback.toastResponse(response, { error: 'Workspace switch was denied. Check your active membership.' })) {
                window.location.reload();
                return;
            }
        } catch (error) {
            feedback.toast('Could not reach the server. Try switching workspaces again.', 'error');
        }
        button.disabled = false;
    });
});
