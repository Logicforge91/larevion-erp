import { readApiResponse } from './api-errors';
import { createToastDeduper } from './toast-dedupe.js';

// Native workspace toast implementation (previously Bootstrap's Toast
// component). The singleton layer prevents duplicate Vite/module execution
// from creating multiple stacks or announcers on one page.

const tones = {
    success: { title: 'Success', modifier: 'success' },
    error: { title: 'Error', modifier: 'danger' },
    warning: { title: 'Warning', modifier: 'warning' },
    info: { title: 'Information', modifier: 'info' },
};

const EXIT_MS = 250;
const MAX_VISIBLE_TOASTS = 4;

const createToastLayer = () => {
    const existing = globalThis.__edunexaToastLayer;
    if (existing) return existing;

    const stack = document.createElement('div');
    stack.className = 'workspace-toast-stack';
    stack.setAttribute('role', 'region');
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
    const layer = { stack, announcers, active: new Map(), shouldSuppress: createToastDeduper() };
    globalThis.__edunexaToastLayer = layer;

    return layer;
};

const { stack, announcers, active, shouldSuppress } = createToastLayer();

export function showToast(message, type = 'info') {
    if (typeof message !== 'string' || !message.trim()) return null;

    const tone = Object.hasOwn(tones, type) ? type : 'info';
    const cleanMessage = message.trim();
    const dedupeKey = `${tone}:${cleanMessage}`;
    const existing = active.get(dedupeKey);
    if (existing?.element?.isConnected) return existing.element;
    active.delete(dedupeKey);

    if (shouldSuppress(dedupeKey)) return null;

    const { title, modifier } = tones[tone];
    const element = document.createElement('div');
    element.className = `workspace-toast workspace-toast--${modifier}`;
    element.setAttribute('role', 'group');
    element.setAttribute('aria-label', `${title} notification`);
    element.innerHTML = `
        <div class="workspace-toast__header">
            <strong></strong>
            <button type="button" class="workspace-toast__close" aria-label="Dismiss notification">&times;</button>
        </div>
        <div class="workspace-toast__body"></div>
    `;
    element.querySelector('strong').textContent = title;
    element.querySelector('.workspace-toast__body').textContent = cleanMessage;

    while (stack.children.length >= MAX_VISIBLE_TOASTS) {
        const oldest = [...active.values()].find((record) => record.element === stack.firstElementChild);
        oldest?.dismiss();
        if (!oldest) stack.firstElementChild?.remove();
    }

    stack.append(element);

    const announcement = document.createElement('span');
    announcement.textContent = `${title}: ${cleanMessage}`;
    const announcer = announcers[tone === 'error' ? 'assertive' : 'polite'];
    announcer.append(announcement);

    let dismissed = false;
    let hideTimer = null;
    const record = { element, dismiss: null };
    const dismiss = () => {
        if (dismissed) return;
        dismissed = true;
        clearTimeout(hideTimer);
        if (active.get(dedupeKey) === record) active.delete(dedupeKey);
        element.classList.remove('is-visible');
        setTimeout(() => {
            element.remove();
            announcement.remove();
        }, EXIT_MS);
    };
    record.dismiss = dismiss;
    active.set(dedupeKey, record);

    element.querySelector('.workspace-toast__close').addEventListener('click', dismiss, { once: true });

    // Enter transition on the next frame so the base (hidden) state is
    // painted first; errors stay until manually dismissed.
    requestAnimationFrame(() => requestAnimationFrame(() => element.classList.add('is-visible')));
    if (tone !== 'error') {
        hideTimer = setTimeout(dismiss, 5000);
    }

    return element;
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
