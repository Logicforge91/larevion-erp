import { debounce } from './api-client.js';

(() => {
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

        document.querySelectorAll('[data-finance-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.financeToast)));
        document.querySelectorAll('[data-finance-print]').forEach((button) => button.addEventListener('click', () => window.print()));
        document.querySelectorAll('[data-finance-download]').forEach((button) => button.addEventListener('click', () => { toast('Receipt PDF prepared for download'); window.setTimeout(() => window.print(), 250); }));

        const schoolId = document.body.dataset.schoolId;
        const apiBase = schoolId ? `/api/v1/schools/${schoolId}` : null;
        const apiRequest = async (path, options = {}) => {
            if (!apiBase) throw new Error('No school workspace is selected.');

            const apiToken = document.querySelector('meta[name="api-token"]')?.content;
            const response = await fetch(`${apiBase}${path}`, {
                credentials: 'same-origin',
                ...options,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    ...(apiToken ? { Authorization: `Bearer ${apiToken}` } : {}),
                    ...(options.headers ?? {}),
                },
            });
            const payload = await window.EdunexaUI.readApiResponse(response, 'The finance request failed.');

            return payload.data ?? payload;
        };

        const closeModal = (modal) => {
            modal?.remove();
            document.body.classList.remove('modal-open');
        };

        const createModal = (title, content) => {
            const modal = document.createElement('div');
            modal.className = 'ui-modal is-open';
            modal.setAttribute('aria-hidden', 'false');
            modal.innerHTML = `<div class="ui-modal__backdrop" data-finance-modal-close></div><div class="ui-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="finance-action-title"><div class="ui-modal__header"><div><p class="eyebrow">Finance action</p><h2 id="finance-action-title"></h2></div><button class="ui-button ui-button--icon" type="button" data-finance-modal-close aria-label="Close form">Ã—</button></div>${content}</div>`;
            modal.querySelector('h2').textContent = title;
            modal.querySelectorAll('[data-finance-modal-close]').forEach((button) => button.addEventListener('click', () => closeModal(modal)));
            document.body.appendChild(modal);
            document.body.classList.add('modal-open');
            return modal;
        };

        const setButtonLoading = (button, label) => {
            const originalLabel = button.textContent;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.replaceChildren();
            const spinner = document.createElement('span');
            spinner.className = 'ui-spinner';
            spinner.setAttribute('aria-hidden', 'true');
            const labelNode = document.createElement('span');
            labelNode.textContent = label;
            button.append(spinner, labelNode);

            return () => {
                button.disabled = false;
                button.removeAttribute('aria-busy');
                button.textContent = originalLabel;
            };
        };

        const renderInvoiceLoading = (state) => {
            state.className = 'ui-state ui-state--loading ui-loading-state ui-loading-state--card';
            state.setAttribute('role', 'status');
            state.setAttribute('aria-live', 'polite');
            state.setAttribute('aria-busy', 'true');
            state.setAttribute('aria-label', 'Loading invoice details');
            state.setAttribute('data-ui-state', 'loading');
            state.innerHTML = '<span class="sr-only">Loading invoice details…</span><p class="ui-loading-state__message">Loading invoice details…</p><span class="ui-skeleton" style="height:22px;width:92%" aria-hidden="true"></span><span class="ui-skeleton" style="height:16px;width:78%" aria-hidden="true"></span><span class="ui-skeleton" style="height:16px;width:64%" aria-hidden="true"></span>';
        };

        const renderInvoiceError = (state, errorMessage, onRetry) => {
            state.className = 'ui-state ui-state--error ui-error-state';
            state.setAttribute('role', 'alert');
            state.setAttribute('aria-live', 'assertive');
            state.removeAttribute('aria-busy');
            state.removeAttribute('aria-label');
            state.setAttribute('data-ui-state', 'error');
            state.innerHTML = '<span class="ui-error-state__icon" aria-hidden="true"><svg class="icon"><use href="#icon-alert-circle"></use></svg></span><strong>Unable to load invoice</strong><p data-finance-invoice-error></p><button class="ui-button ui-button--outline ui-button--sm" type="button" data-ui-retry data-ui-retry-mode="event" data-ui-retry-target="finance-invoice">Try again</button>';
            state.querySelector('[data-finance-invoice-error]').textContent = errorMessage;
            state.querySelector('[data-ui-retry]')?.addEventListener('click', onRetry, { once: true });
        };

        const openPaymentModal = (button) => {
            const modal = createModal(`Record payment · ${button.dataset.invoice}`, '<form class="finance-form" data-finance-payment-form><p class="modal-copy" data-finance-payment-copy></p><label>Amount<input name="amount" type="number" min="0.01" step="0.01" required></label><label>Receipt number<input name="receipt_number" type="text" required></label><label>Payment method<select name="payment_method" required><option value="cash">Cash</option><option value="cheque">Cheque</option><option value="card">Card</option><option value="bank_transfer">Bank transfer</option><option value="online">Online</option><option value="upi">UPI</option></select></label><label>Reference<input name="reference" type="text" maxlength="120" placeholder="Optional transaction reference"></label><p class="form-error" data-finance-form-error hidden></p><div class="ui-modal__actions"><button class="ui-button ui-button--outline" type="button" data-finance-modal-close>Cancel</button><button class="ui-button ui-button--primary" type="submit">Record payment</button></div></form>');
            const form = modal.querySelector('[data-finance-payment-form]');
            modal.querySelector('[data-finance-payment-copy]').textContent = `${button.dataset.student} has an outstanding balance of ${button.dataset.balance}. The payment will be recorded against this invoice and audited.`;
            const amount = form.querySelector('[name="amount"]');
            amount.max = button.dataset.balance;
            amount.value = button.dataset.balance;
            form.querySelector('[name="receipt_number"]').value = `RCPT-${Date.now()}`;
            amount.focus();
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const submit = form.querySelector('button[type="submit"]');
                const error = form.querySelector('[data-finance-form-error]');
                const restoreSubmit = setButtonLoading(submit, 'Recording…');
                error.hidden = true;
                try {
                    await apiRequest(`/fee-invoices/${button.dataset.invoiceId}/payments`, { method: 'POST', body: JSON.stringify(Object.fromEntries(new FormData(form))) });
                    closeModal(modal);
                    toast('Payment recorded successfully.', 'success');
                    window.setTimeout(() => window.location.reload(), 650);
                } catch (requestError) {
                    error.textContent = requestError.message;
                    error.hidden = false;
                    restoreSubmit();
                }
            });
        };

        document.querySelectorAll('[data-finance-record-payment]').forEach((button) => button.addEventListener('click', () => openPaymentModal(button)));
        document.querySelector('[data-finance-scroll-collection]')?.addEventListener('click', () => {
            const firstInvoice = document.querySelector('[data-finance-record-payment]:not(:disabled)');
            if (!firstInvoice) {
                toast('There are no invoices with an outstanding balance.');
                return;
            }
            firstInvoice.scrollIntoView({ behavior: 'smooth', block: 'center' });
            window.setTimeout(() => firstInvoice.focus(), 400);
        });

        const categoryForm = document.querySelector('[data-finance-category-form]');
        categoryForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submit = categoryForm.querySelector('button[type="submit"]');
            const error = categoryForm.querySelector('[data-finance-form-error]');
            const restoreSubmit = setButtonLoading(submit, 'Saving…');
            error.hidden = true;
            try {
                const values = Object.fromEntries(new FormData(categoryForm));
                await apiRequest('/fee-categories', { method: 'POST', body: JSON.stringify({ ...values, is_active: true }) });
                toast('Fee category saved successfully.', 'success');
                window.setTimeout(() => window.location.reload(), 650);
            } catch (requestError) {
                error.textContent = requestError.message;
                error.hidden = false;
                restoreSubmit();
            }
        });
        document.querySelector('[data-finance-scroll-category]')?.addEventListener('click', () => {
            categoryForm?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            categoryForm?.querySelector('[name="name"]')?.focus();
        });

        document.querySelectorAll('[data-finance-view-invoice]').forEach((button) => button.addEventListener('click', async () => {
            const modal = createModal(`Invoice ${button.dataset.invoice}`, '<div class="ui-state ui-state--loading ui-loading-state ui-loading-state--card" role="status" aria-live="polite" aria-busy="true" aria-label="Loading invoice details" data-ui-state="loading" data-finance-invoice-state><span class="sr-only">Loading invoice details…</span><p class="ui-loading-state__message">Loading invoice details…</p><span class="ui-skeleton" style="height:22px;width:92%" aria-hidden="true"></span><span class="ui-skeleton" style="height:16px;width:78%" aria-hidden="true"></span><span class="ui-skeleton" style="height:16px;width:64%" aria-hidden="true"></span></div>');
            const loadInvoice = async () => {
                const details = modal.querySelector('[data-finance-invoice-state]');
                if (!details) return;
                renderInvoiceLoading(details);
                try {
                    const invoice = await apiRequest(`/fee-invoices/${button.dataset.invoiceId}`);
                    details.className = 'modal-copy';
                    details.removeAttribute('role');
                    details.removeAttribute('aria-live');
                    details.removeAttribute('aria-busy');
                    details.removeAttribute('aria-label');
                    details.removeAttribute('data-ui-state');
                    details.textContent = `${invoice.student?.name ?? 'Student'}\nDue ${invoice.due_date ?? '—'}\nTotal ${invoice.total} · Paid ${invoice.amount_paid} · Outstanding ${invoice.outstanding}\nStatus ${invoice.status_label}`;
                } catch (requestError) {
                    renderInvoiceError(details, requestError.message, loadInvoice);
                }
            };

            await loadInvoice();
        }));

        const search = document.querySelector('[data-finance-search]');
        const classFilter = document.querySelector('[data-finance-class-filter]');
        const statusFilter = document.querySelector('[data-finance-status-filter]');
        const rows = [...document.querySelectorAll('[data-finance-row]')];
        const visibleCount = document.querySelector('[data-finance-visible-count]');
        const footerCount = document.querySelector('[data-finance-footer-count]');
        const applyFilters = () => {
            const term = search?.value.trim().toLowerCase() || '';
            const className = classFilter?.value.trim().toLowerCase() || '';
            const status = statusFilter?.value.trim().toLowerCase() || '';
            let visible = 0;
            rows.forEach((row) => {
                const show = (!term || row.dataset.search?.includes(term)) && (!className || row.dataset.class?.trim().toLowerCase() === className) && (!status || row.dataset.status?.trim().toLowerCase() === status);
                row.hidden = !show;
                if (show) visible += 1;
            });
            if (visibleCount) visibleCount.textContent = visible;
            if (footerCount) footerCount.textContent = visible;
        };
        search?.addEventListener('input', debounce(applyFilters, 180));
        classFilter?.addEventListener('change', applyFilters);
        statusFilter?.addEventListener('change', applyFilters);
    })();
