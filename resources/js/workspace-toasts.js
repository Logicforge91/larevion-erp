import { readApiResponse } from './api-errors';

// Native toast implementation (previously Bootstrap's Toast component).
// Behavior parity: stacked top-right notifications, dismiss button,
// auto-hide after 5s for non-error tones, errors stay until dismissed,
// and a visually-hidden live region announces every toast. Styles live
// in ../css/workspace-feedback.css (.ui-toast*); this module owns only
// lifecycle/timing so app.js no longer needs the Bootstrap CSS bundle.

const tones = {
    success: { title: 'Success', modifier: 'success' },
    error: { title: 'Error', modifier: 'danger' },
    warning: { title: 'Warning', modifier: 'warning' },
    info: { title: 'Information', modifier: 'info' },
};

const EXIT_MS = 250;

const stack = document.createElement('div');
stack.className = 'workspace-toast-stack';
stack.setAttribute('aria-label', 'Notifications');

const announcers = {};
for (const priority of ['polite', 'assertive']) {
    const region = document.createElement('div');
    region.className = 'sr-only';
    region.setAttribute('aria-live', priority);
    region.setAttribute('aria-relevant', 'additions');
    document.body.append(region);
    announcers[priority] = region;
}
document.body.append(stack);

export function showToast(message, type = 'info') {
    if (typeof message !== 'string' || !message.trim()) return;

    const tone = Object.hasOwn(tones, type) ? type : 'info';
    const { title, modifier } = tones[tone];
    const element = document.createElement('div');
    element.className = `ui-toast ui-toast--${modifier}`;
    element.setAttribute('role', 'group');
    element.setAttribute('aria-label', `${title} notification`);
    element.innerHTML = `
        <div class="ui-toast__header">
            <strong></strong>
            <button type="button" class="ui-toast__close" aria-label="Dismiss notification">&times;</button>
        </div>
        <div class="ui-toast__body"></div>
    `;
    element.querySelector('strong').textContent = title;
    element.querySelector('.ui-toast__body').textContent = message;
    stack.append(element);

    const announcement = document.createElement('span');
    announcement.textContent = `${title}: ${message}`;
    const announcer = announcers[tone === 'error' ? 'assertive' : 'polite'];
    announcer.append(announcement);

    let dismissed = false;
    let hideTimer = null;
    const dismiss = () => {
        if (dismissed) return;
        dismissed = true;
        clearTimeout(hideTimer);
        element.classList.remove('is-visible');
        setTimeout(() => {
            element.remove();
            announcement.remove();
        }, EXIT_MS);
    };

    element.querySelector('.ui-toast__close').addEventListener('click', dismiss, { once: true });

    // Enter transition on the next frame so the base (hidden) state is
    // painted first; errors stay until manually dismissed.
    requestAnimationFrame(() => requestAnimationFrame(() => element.classList.add('is-visible')));
    if (tone !== 'error') {
        hideTimer = setTimeout(dismiss, 5000);
    }
}

export async function toastResponse(response, { success, error = 'The request could not be completed.' } = {}) {
    try {
        await readApiResponse(response.clone(), error);
    } catch (failure) {
        showToast(failure.message, 'error');
        return false;
    }

    if (success) showToast(success, 'success');
    return true;
}
