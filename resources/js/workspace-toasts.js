import Toast from 'bootstrap/js/dist/toast';
import { readApiResponse } from './api-errors';

const tones = {
    success: { title: 'Success', color: 'success' },
    error: { title: 'Error', color: 'danger' },
    warning: { title: 'Warning', color: 'warning' },
    info: { title: 'Information', color: 'info' },
};

const stack = document.createElement('div');
stack.className = 'toast-container position-fixed top-0 end-0 p-3 workspace-toast-stack';
stack.setAttribute('aria-label', 'Notifications');

const announcers = {};
for (const priority of ['polite', 'assertive']) {
    const region = document.createElement('div');
    region.className = 'visually-hidden';
    region.setAttribute('aria-live', priority);
    region.setAttribute('aria-relevant', 'additions');
    document.body.append(region);
    announcers[priority] = region;
}
document.body.append(stack);

export function showToast(message, type = 'info') {
    if (typeof message !== 'string' || !message.trim()) return;

    const tone = Object.hasOwn(tones, type) ? type : 'info';
    const { title, color } = tones[tone];
    const element = document.createElement('div');
    element.className = `toast border-start border-4 border-${color}`;
    element.setAttribute('role', 'group');
    element.setAttribute('aria-label', `${title} notification`);
    element.innerHTML = `
        <div class="toast-header">
            <strong class="me-auto"></strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Dismiss notification"></button>
        </div>
        <div class="toast-body text-break"></div>
    `;
    element.querySelector('strong').textContent = title;
    element.querySelector('.toast-body').textContent = message;
    stack.append(element);

    const announcement = document.createElement('span');
    announcement.textContent = `${title}: ${message}`;
    const announcer = announcers[tone === 'error' ? 'assertive' : 'polite'];
    const toast = Toast.getOrCreateInstance(element, { autohide: tone !== 'error', delay: 5000 });
    element.addEventListener('hidden.bs.toast', () => {
        toast.dispose();
        element.remove();
        announcement.remove();
    }, { once: true });
    toast.show();
    announcer.append(announcement);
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
