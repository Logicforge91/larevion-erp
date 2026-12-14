import '../css/super-admin-icons.css';
import Modal from 'bootstrap/js/dist/modal';


const confirmation = document.querySelector('[data-workspace-confirmation]');
if (confirmation) {
    const dialog = Modal.getOrCreateInstance(confirmation);
    const message = confirmation.querySelector('[data-workspace-confirmation-message]');
    const confirmButton = confirmation.querySelector('[data-workspace-confirmation-submit]');
    let pendingSubmission = null;
    let approvedForm = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form.matches('form[data-confirm]') || form === approvedForm || event.defaultPrevented) {
            return;
        }

        event.preventDefault();
        pendingSubmission = { form, submitter: event.submitter };
        message.textContent = form.dataset.confirm;
        dialog.show(event.submitter);
    });

    confirmButton.addEventListener('click', () => {
        if (!pendingSubmission) {
            return;
        }

        const { form, submitter } = pendingSubmission;
        approvedForm = form;
        try {
            form.requestSubmit(submitter || undefined);
        } finally {
            approvedForm = null;
            dialog.hide();
        }
    });

    confirmation.addEventListener('hidden.bs.modal', () => {
        pendingSubmission?.submitter?.focus();
        pendingSubmission = null;
    });
}
