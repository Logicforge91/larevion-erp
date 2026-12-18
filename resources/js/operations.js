import './operations/records.js';
import './operations/reports.js';

document.querySelectorAll('[data-library-copy-form]').forEach((form) => {
    const select = form.querySelector('[data-library-book-select]');
    if (!select) return;
    const template = form.action;
    const sync = () => { form.action = template.replace('__BOOK__', select.value || '__BOOK__'); };
    select.addEventListener('change', sync);
    sync();
});

document.querySelectorAll('[data-transport-stop-form]').forEach((form) => {
    const select = form.querySelector('[data-transport-route-select]');
    if (!select) return;
    const template = form.action;
    const sync = () => { form.action = template.replace('__ROUTE__', select.value || '__ROUTE__'); };
    select.addEventListener('change', sync);
    sync();
});
