import '../css/bootstrap-workspace.css';
import '../css/workspace-feedback.css';
import './components/workspace-theme';
import { showToast, toastResponse } from './workspace-toasts';
import { readApiResponse } from './api-errors';
import { apiGet, apiRequest, debounce, invalidateApiCache } from './api-client';

const createFeedbackLayer = () => {
    const layer = document.createElement('div');
    layer.className = 'ui-feedback-layer';
    layer.innerHTML = `
        <div class="ui-global-dialog" data-global-dialog aria-hidden="true">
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
        <div class="ui-global-dialog" data-global-form-dialog aria-hidden="true">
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

const portalFinder = document.querySelector('[data-portal-finder]');

if (portalFinder) {
    const searchInput = portalFinder.querySelector('[data-portal-search]');
    const filterButtons = [...portalFinder.querySelectorAll('[data-portal-filter]')];
    const portalCards = [...document.querySelectorAll('[data-portal-card]')];
    const count = portalFinder.querySelector('[data-portal-count]');
    const emptyState = document.querySelector('[data-portal-empty]');
    let activeFilter = 'all';

    const updatePortalResults = () => {
        const query = searchInput?.value.trim().toLowerCase() || '';
        let visibleCount = 0;

        portalCards.forEach((card) => {
            const matchesFilter = activeFilter === 'all' || card.dataset.portalGroup === activeFilter;
            const matchesQuery = !query || (card.dataset.portalSearchText || '').includes(query);
            const isVisible = matchesFilter && matchesQuery;

            card.hidden = !isVisible;
            if (isVisible) {
                visibleCount += 1;
            }
        });

        ['learner', 'team'].forEach((group) => {
            const groupHasVisibleCards = portalCards.some((card) => card.dataset.portalGroup === group && !card.hidden);
            const groupGrid = document.querySelector(`[data-portal-group-grid="${group}"]`);
            const groupHeading = document.querySelector(`[data-portal-group-heading="${group}"]`);

            if (groupGrid) {
                groupGrid.hidden = !groupHasVisibleCards;
            }
            if (groupHeading) {
                groupHeading.hidden = !groupHasVisibleCards;
            }
        });

        if (count) {
            count.textContent = `${visibleCount} ${visibleCount === 1 ? 'portal' : 'portals'} available`;
        }
        if (emptyState) {
            emptyState.hidden = visibleCount > 0;
        }
    };

    searchInput?.addEventListener('input', updatePortalResults);
    filterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activeFilter = button.dataset.portalFilter || 'all';
            filterButtons.forEach((filterButton) => {
                const isActive = filterButton === button;
                filterButton.classList.toggle('is-active', isActive);
                filterButton.setAttribute('aria-pressed', String(isActive));
            });
            updatePortalResults();
        });
    });
}

const previewCard = document.querySelector('[data-preview-card]');

if (previewCard) {
    const previewTabs = [...previewCard.querySelectorAll('[data-preview-role]')];
    const previewHeadline = previewCard.querySelector('[data-preview-headline]');
    const previewGreeting = previewCard.querySelector('[data-preview-greeting]');
    const previewMetrics = [...previewCard.querySelectorAll('[data-preview-metric]')];
    const previewAgenda = previewCard.querySelector('[data-preview-agenda]');
    const agendaItems = previewAgenda
        ? [...previewAgenda.querySelectorAll(':scope > div:not(.edunexa-dashboard-card__section-label)')]
        : [];

    previewTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            previewTabs.forEach((candidate) => {
                const isActive = candidate === tab;
                candidate.classList.toggle('is-active', isActive);
                candidate.setAttribute('aria-pressed', String(isActive));
            });

            if (tab.dataset.previewAccent) {
                previewCard.style.setProperty('--preview-accent', tab.dataset.previewAccent);
            }
            if (previewHeadline && tab.dataset.previewHeadline) {
                previewHeadline.textContent = tab.dataset.previewHeadline;
            }
            if (previewGreeting && tab.dataset.previewRoleLabel) {
                previewGreeting.textContent = `Good morning · ${tab.dataset.previewRoleLabel} view`;
            }

            const focusIndex = Number(tab.dataset.previewFocus || 0);
            previewMetrics.forEach((metric, index) => {
                metric.classList.toggle('is-focus', index === focusIndex);
            });

            if (agendaItems.length > 1) {
                const priorities = (tab.dataset.previewPriority || '')
                    .split(',')
                    .map((keyword) => keyword.trim())
                    .filter(Boolean);
                const rank = (item) => {
                    const text = item.textContent.toLowerCase();
                    const index = priorities.findIndex((keyword) => text.includes(keyword));
                    return index === -1 ? priorities.length : index;
                };
                [...agendaItems]
                    .sort((a, b) => rank(a) - rank(b))
                    .forEach((item) => previewAgenda.appendChild(item));
            }
        });
    });
}

document.querySelectorAll('[data-edunexa-enquiry]').forEach((form) => {
    const submit = form.querySelector('button[type="submit"]');
    const label = submit.textContent;
    form.addEventListener('submit', () => {
        submit.disabled = true;
        submit.textContent = 'Sending…';
        form.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        submit.textContent = label;
        form.removeAttribute('aria-busy');
    });
});

/* Shared public-site mobile navigation (partials/edunexa-header). */
document.querySelectorAll('[data-site-nav-toggle]').forEach((toggle) => {
    const header = toggle.closest('.site-header');
    const nav = header?.querySelector('#site-main-nav');

    if (!header || !nav) {
        return;
    }

    const setOpen = (open) => {
        header.classList.toggle('is-nav-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
    };

    toggle.addEventListener('click', () => {
        setOpen(!header.classList.contains('is-nav-open'));
    });

    nav.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !header.classList.contains('is-nav-open')) {
            return;
        }
        setOpen(false);
        toggle.focus();
    });

    window.matchMedia('(min-width: 901px)').addEventListener('change', (event) => {
        if (event.matches) {
            setOpen(false);
        }
    });
});
