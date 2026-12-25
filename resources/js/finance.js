import { debounce } from './api-client.js';

(() => {
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

        const handleFinanceAction = (button) => {
            const message = (button.dataset.financeToast ?? '').toLowerCase();
            const label = button.textContent.toLowerCase();
            if (message.includes('statement upload')) {
                openReconciliationImport();
                return;
            }
            if (message.includes('matching rules')) {
                autoMatchReconciliations(button);
                return;
            }
            if (message.includes('reminder')) {
                sendOutstandingReminders(button);
                return;
            }
            if (message.includes('download') || message.includes('export')) {
                downloadFinanceReport(button);
                return;
            }
            if (message.includes('custom report') || message.includes('schedule')) {
                window.location.assign('/reports/export');
                return;
            }
            const createTypes = [
                ['account', 'account'],
                ['expense', 'expense'],
                ['income', 'income'],
                ['invoice', 'invoice'],
                ['refund', 'refund'],
                ['scholarship', 'scholarship'],
                ['structure', 'structure'],
            ];
            const createType = createTypes.find(([needle]) => message.includes(`${needle} form`) || message.includes(`${needle} application`) || label.includes(`add ${needle}`) || label.includes(`create ${needle}`) || label.includes(`generate ${needle}`) || label.includes(`new ${needle}`));
            if (createType) {
                openCreateAction(createType[1]).catch((error) => toast(error.message, 'error'));
                return;
            }
            if (message.includes('export') || message.includes('download')) {
                downloadFinanceData(button);
                return;
            }
            if (message.includes('filter')) {
                button.closest('.finance-content')?.querySelector('select, input[type="search"]')?.focus();
                return;
            }
            const row = button.closest('tr');
            if (row) {
                openFinanceRowDetails(row);
                return;
            }
            toast('This finance action is not available for the current workspace.', 'warning');
        };

        document.querySelectorAll('[data-finance-toast]').forEach((button) => button.addEventListener('click', () => handleFinanceAction(button)));
        document.querySelectorAll('[data-finance-print]').forEach((button) => button.addEventListener('click', () => window.print()));
        document.querySelectorAll('[data-finance-download]').forEach((button) => button.addEventListener('click', () => window.setTimeout(() => window.print(), 250)));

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

        const downloadCsv = (filename, rows) => {
            if (!rows.length) {
                toast('There is no data to export.', 'warning');
                return;
            }
            const columns = [...new Set(rows.flatMap((row) => Object.keys(row)))];
            const csv = [columns, ...rows.map((row) => columns.map((column) => row[column] ?? ''))]
                .map((row) => row.map((value) => '"' + String(value).replaceAll('"', '""') + '"').join(','))
                .join('\n');
            const link = document.createElement('a');
            link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
            link.download = filename;
            link.click();
            URL.revokeObjectURL(link.href);
        };

        const openReconciliationImport = () => {
            const modal = createModal('Import bank statement', [
                '<form class="finance-form" data-reconciliation-form>',
                '<label>Provider<input name="provider" required maxlength="40" placeholder="Bank or gateway"></label>',
                '<label>External reference<input name="external_reference" required maxlength="180"></label>',
                '<label>Statement date<input name="statement_date" type="date" required value="' + today() + '"></label>',
                '<label>Amount<input name="amount" type="number" min="0.01" step="0.01" required></label>',
                '<label>Currency<input name="currency" value="LKR" maxlength="3" required></label>',
                '<label>Notes<textarea name="notes" rows="3"></textarea></label>',
                '<p class="form-error" data-finance-form-error hidden></p>',
                '<div class="ui-modal__actions"><button class="ui-button ui-button--outline" type="button" data-finance-modal-close>Cancel</button><button class="ui-button ui-button--primary" type="submit">Import transaction</button></div>',
                '</form>',
            ].join(''));
            modal.querySelectorAll('[data-finance-modal-close]').forEach((button) => button.addEventListener('click', () => closeModal(modal)));
            modal.querySelector('form').addEventListener('submit', async (event) => {
                event.preventDefault();
                const form = event.currentTarget;
                const submit = form.querySelector('[type="submit"]');
                submit.disabled = true;
                try {
                    await apiRequest('/payments/reconciliation', { method: 'POST', body: JSON.stringify(Object.fromEntries(new FormData(form))) });
                    closeModal(modal);
                    toast('Bank transaction imported.', 'success');
                    window.setTimeout(() => window.location.reload(), 500);
                } catch (error) {
                    form.querySelector('[data-finance-form-error]').textContent = error.message;
                    form.querySelector('[data-finance-form-error]').hidden = false;
                    submit.disabled = false;
                }
            });
        };

        const autoMatchReconciliations = async (button) => {
            const restore = setButtonLoading(button, 'Matching…');
            try {
                const result = await apiRequest('/payments/reconciliation/auto-match', { method: 'POST' });
                toast((result.matched ?? 0) + ' reconciliation transaction(s) matched.', 'success');
                window.setTimeout(() => window.location.reload(), 500);
            } catch (error) {
                toast(error.message, 'error');
            } finally {
                restore();
            }
        };

        const sendOutstandingReminders = async (button) => {
            const restore = setButtonLoading(button, 'Sending…');
            try {
                const result = await apiRequest('/finance/reminders', { method: 'POST' });
                toast((result.recipients ?? 0) + ' parent reminder(s) queued.', 'success');
            } catch (error) {
                toast(error.message, 'error');
            } finally {
                restore();
            }
        };

        const downloadFinanceReport = async (button) => {
            const restore = setButtonLoading(button, 'Preparing…');
            const path = window.location.pathname;
            const label = button.textContent.toLowerCase();
            const endpoint = label.includes('fee collection') ? '/fees/collection-summary'
                : label.includes('income statement') ? '/finance/profit-loss'
                : label.includes('general ledger') ? '/finance/general-ledger'
                : label.includes('bank reconciliation') ? '/payments/reconciliation'
                : path.includes('/expenses') ? '/finance/expenses'
                : path.includes('/income') ? '/finance/income'
                : path.includes('/accounts') ? '/finance/general-ledger'
                : path.includes('/reconciliation') ? '/payments/reconciliation'
                : path.includes('/outstanding') ? '/fees/outstanding'
                    : path.includes('/collection') ? '/fees/collection-summary'
                        : path.includes('/invoice') ? '/fee-invoices'
                                : path.includes('/refunds') ? '/refund-requests'
                                    : '/finance/profit-loss';
            try {
                const payload = await apiRequest(endpoint, { method: 'GET' });
                const rows = listData(payload);
                downloadCsv('finance-' + endpoint.split('/').pop() + '-' + today() + '.csv', rows.length ? rows : [payload]);
                toast('Finance report downloaded.', 'success');
            } catch (error) {
                toast(error.message, 'error');
            } finally {
                restore();
            }
        };

        const closeModal = (modal) => {
            modal?.remove();
            document.body.classList.remove('modal-open');
        };

        const createModal = (title, content) => {
            const modal = document.createElement('div');
            modal.className = 'ui-modal is-open';
            modal.setAttribute('aria-hidden', 'false');
            modal.innerHTML = `<div class="ui-modal__backdrop" data-finance-modal-close></div><div class="ui-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="finance-action-title"><div class="ui-modal__header"><div><p class="eyebrow">Finance action</p><h2 id="finance-action-title"></h2></div><button class="ui-button ui-button--icon" type="button" data-finance-modal-close aria-label="Close form">×</button></div>${content}</div>`;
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

        const escapeHtml = (value) => String(value ?? '').replace(/[&<>'"]/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' }[character]));
        const today = () => new Date().toISOString().slice(0, 10);
        const listData = (payload) => Array.isArray(payload) ? payload : (Array.isArray(payload?.data) ? payload.data : []);
        const optionMarkup = (options) => options.map((option) => `<option value="${escapeHtml(option.value)}">${escapeHtml(option.label)}</option>`).join('');

        const openCreateForm = ({ title, path, fields, transform = (values) => values, successMessage }) => {
            const content = `<form class="finance-form" data-finance-create-form>${fields.map((field) => {
                const required = field.required ? ' required' : '';
                const value = field.value ?? '';
                if (field.type === 'select') {
                    return `<label>${escapeHtml(field.label)}<select name="${escapeHtml(field.name)}"${required}><option value="">Select ${escapeHtml(field.label.toLowerCase())}</option>${optionMarkup(field.options ?? [])}</select></label>`;
                }
                if (field.type === 'textarea') {
                    return `<label>${escapeHtml(field.label)}<textarea name="${escapeHtml(field.name)}" rows="3"${required} placeholder="${escapeHtml(field.placeholder ?? '')}">${escapeHtml(value)}</textarea></label>`;
                }

                return `<label>${escapeHtml(field.label)}<input name="${escapeHtml(field.name)}" type="${escapeHtml(field.type ?? 'text')}" value="${escapeHtml(value)}"${field.min !== undefined ? ` min="${escapeHtml(field.min)}"` : ''}${field.step !== undefined ? ` step="${escapeHtml(field.step)}"` : ''}${required} placeholder="${escapeHtml(field.placeholder ?? '')}"></label>`;
            }).join('')}<p class="form-error" data-finance-form-error hidden></p><div class="ui-modal__actions"><button class="ui-button ui-button--outline" type="button" data-finance-modal-close>Cancel</button><button class="ui-button ui-button--primary" type="submit">Save</button></div></form>`;
            const modal = createModal(title, content);
            const form = modal.querySelector('[data-finance-create-form]');
            const error = form.querySelector('[data-finance-form-error]');
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const submit = form.querySelector('button[type="submit"]');
                const restoreSubmit = setButtonLoading(submit, 'Saving…');
                error.hidden = true;
                try {
                    await apiRequest(path, { method: 'POST', body: JSON.stringify(transform(Object.fromEntries(new FormData(form)))) });
                    closeModal(modal);
                    toast(successMessage, 'success');
                    window.setTimeout(() => window.location.reload(), 650);
                } catch (requestError) {
                    error.textContent = requestError.message;
                    error.hidden = false;
                    restoreSubmit();
                }
            });
            form.querySelector('input, select, textarea')?.focus();
        };

        const openCreateAction = async (type) => {
            if (type === 'account') {
                const groups = listData(await apiRequest('/finance/account-groups'));
                openCreateForm({
                    title: 'Add account',
                    path: '/finance/accounts',
                    fields: [
                        { name: 'account_group_id', label: 'Account group', type: 'select', required: true, options: groups.map((group) => ({ value: group.id, label: `${group.name} (${group.code})` })) },
                        { name: 'name', label: 'Account name', required: true, placeholder: 'Example: School bank account' },
                        { name: 'code', label: 'Account code', required: true, placeholder: 'Example: 1100' },
                        { name: 'description', label: 'Description', type: 'textarea' },
                    ],
                    successMessage: 'Account saved successfully.',
                });
                return;
            }

            if (type === 'expense' || type === 'income') {
                const [categories, accounts, years] = await Promise.all([
                    apiRequest(`/finance/${type === 'expense' ? 'expense' : 'income'}-categories`),
                    apiRequest('/finance/accounts?is_active=1&per_page=100'),
                    apiRequest('/finance/financial-years?status=open'),
                ]);
                const categoryRows = listData(categories);
                const accountRows = listData(accounts);
                const yearRows = listData(years);
                const currentYear = yearRows.find((year) => year.is_current) ?? yearRows[0];
                const periods = currentYear ? listData(await apiRequest(`/finance/periods?financial_year_id=${encodeURIComponent(currentYear.id)}`)) : [];
                const prefix = type === 'expense' ? 'EXP' : 'INC';
                const categoryName = type === 'expense' ? 'Expense category' : 'Income category';
                const accountName = type === 'expense' ? 'Credit account' : 'Debit account';
                const formFields = [
                    { name: type === 'expense' ? 'expense_category_id' : 'income_category_id', label: categoryName, type: 'select', required: true, options: categoryRows.map((category) => ({ value: category.id, label: `${category.name} (${category.code})` })) },
                    { name: type === 'expense' ? 'credit_account_id' : 'debit_account_id', label: accountName, type: 'select', required: true, options: accountRows.map((account) => ({ value: account.id, label: `${account.code} · ${account.name}` })) },
                    { name: type === 'expense' ? 'expense_account_id' : 'income_account_id', label: 'Posting account', type: 'select', options: accountRows.map((account) => ({ value: account.id, label: `${account.code} · ${account.name}` })) },
                    { name: 'financial_year_id', label: 'Financial year', type: 'select', required: true, options: yearRows.map((year) => ({ value: year.id, label: year.name })) },
                    { name: 'accounting_period_id', label: 'Accounting period', type: 'select', required: true, options: periods.map((period) => ({ value: period.id, label: period.name })) },
                    { name: `${type}_number`, label: `${type === 'expense' ? 'Expense' : 'Income'} number`, required: true, value: `${prefix}-${Date.now()}` },
                    { name: type === 'expense' ? 'vendor_name' : 'source', label: type === 'expense' ? 'Vendor name' : 'Income source' },
                    { name: 'description', label: 'Description', type: 'textarea', required: true },
                    { name: 'amount', label: 'Amount', type: 'number', required: true, min: '0.01', step: '0.01' },
                    { name: type === 'expense' ? 'expense_date' : 'income_date', label: 'Date', type: 'date', required: true, value: today() },
                    { name: 'status', label: 'Status', type: 'select', options: [{ value: 'draft', label: 'Draft' }, { value: 'approved', label: 'Approved' }, { value: 'posted', label: 'Posted' }] },
                ];
                openCreateForm({ title: type === 'expense' ? 'Add expense' : 'Add income', path: `/finance/${type === 'expense' ? 'expenses' : 'income'}`, fields: formFields, successMessage: `${type === 'expense' ? 'Expense' : 'Income'} saved successfully.` });
                return;
            }

            if (type === 'invoice') {
                const students = listData(await apiRequest('/students?per_page=100&status=active'));
                openCreateForm({
                    title: 'Generate invoice',
                    path: '/fee-invoices',
                    fields: [
                        { name: 'student_id', label: 'Student', type: 'select', required: true, options: students.map((student) => ({ value: student.id, label: `${student.first_name ?? ''} ${student.last_name ?? ''} · ${student.admission_number ?? ''}`.trim() })) },
                        { name: 'invoice_number', label: 'Invoice number', required: true, value: `INV-${Date.now()}` },
                        { name: 'due_date', label: 'Due date', type: 'date', required: true, value: today() },
                        { name: 'subtotal', label: 'Subtotal', type: 'number', required: true, min: '0', step: '0.01' },
                        { name: 'discount', label: 'Discount', type: 'number', min: '0', step: '0.01', value: '0' },
                        { name: 'status', label: 'Status', type: 'select', options: [{ value: 'issued', label: 'Issued' }, { value: 'draft', label: 'Draft' }] },
                    ],
                    successMessage: 'Invoice created successfully.',
                });
                return;
            }

            if (type === 'refund') {
                const payments = listData(await apiRequest('/payments?per_page=100'));
                openCreateForm({
                    title: 'New refund request',
                    path: '/refund-requests',
                    fields: [
                        { name: 'payment_id', label: 'Payment', type: 'select', required: true, options: payments.map((payment) => ({ value: payment.id, label: `${payment.payment_number ?? payment.id} · ${payment.amount ?? ''}` })) },
                        { name: 'amount', label: 'Refund amount', type: 'number', required: true, min: '0.01', step: '0.01' },
                        { name: 'reason', label: 'Reason', type: 'textarea', required: true },
                    ],
                    successMessage: 'Refund request submitted successfully.',
                });
                return;
            }

            if (type === 'scholarship') {
                const [students, years] = await Promise.all([apiRequest('/students?per_page=100&status=active'), apiRequest('/academic/years')]);
                openCreateForm({
                    title: 'Add scholarship',
                    path: '/scholarships',
                    fields: [
                        { name: 'student_id', label: 'Student', type: 'select', required: true, options: listData(students).map((student) => ({ value: student.id, label: `${student.first_name ?? ''} ${student.last_name ?? ''} · ${student.admission_number ?? ''}`.trim() })) },
                        { name: 'academic_year_id', label: 'Academic year', type: 'select', required: true, options: listData(years).map((year) => ({ value: year.id, label: year.name })) },
                        { name: 'name', label: 'Scholarship name', required: true },
                        { name: 'eligibility_criteria', label: 'Eligibility criteria', type: 'textarea' },
                        { name: 'discount_type', label: 'Discount type', type: 'select', required: true, options: [{ value: 'fixed', label: 'Fixed amount' }, { value: 'percent', label: 'Percentage' }] },
                        { name: 'discount_value', label: 'Discount value', type: 'number', required: true, min: '0', step: '0.01' },
                        { name: 'status', label: 'Status', type: 'select', options: [{ value: 'pending', label: 'Pending' }, { value: 'approved', label: 'Approved' }] },
                    ],
                    successMessage: 'Scholarship saved successfully.',
                });
                return;
            }

            if (type === 'structure') {
                const [years, types] = await Promise.all([apiRequest('/academic/years'), apiRequest('/fee-types')]);
                openCreateForm({
                    title: 'Create fee structure',
                    path: '/fee-structures',
                    transform: (values) => ({ ...values, items: [{ fee_type_id: values.fee_type_id, name: values.item_name, amount: values.item_amount }] }),
                    fields: [
                        { name: 'academic_year_id', label: 'Academic year', type: 'select', required: true, options: listData(years).map((year) => ({ value: year.id, label: year.name })) },
                        { name: 'name', label: 'Structure name', required: true },
                        { name: 'code', label: 'Structure code', required: true },
                        { name: 'billing_cycle', label: 'Billing cycle', type: 'select', required: true, options: [{ value: 'monthly', label: 'Monthly' }, { value: 'term', label: 'Term' }, { value: 'annual', label: 'Annual' }] },
                        { name: 'fee_type_id', label: 'Fee type', type: 'select', required: true, options: listData(types).map((feeType) => ({ value: feeType.id, label: feeType.name })) },
                        { name: 'item_name', label: 'Fee item name', required: true },
                        { name: 'item_amount', label: 'Fee item amount', type: 'number', required: true, min: '0', step: '0.01' },
                        { name: 'status', label: 'Status', type: 'select', options: [{ value: 'draft', label: 'Draft' }, { value: 'published', label: 'Published' }] },
                    ],
                    successMessage: 'Fee structure saved successfully.',
                });
            }
        };

        const downloadFinanceData = (button) => {
            const container = button.closest('.finance-table-card, .finance-report-list, .finance-content');
            const table = container?.querySelector('table');
            const rows = table ? [...table.querySelectorAll('tr')] : [...(container?.querySelectorAll('.finance-report-list > div') ?? [])];
            if (rows.length === 0) {
                toast('There are no finance records available to export.', 'warning');
                return;
            }
            const values = rows.map((row) => [...row.querySelectorAll('th, td')].map((cell) => cell.textContent.replace(/\s+/g, ' ').trim()).filter(Boolean));
            const csv = values.map((row) => row.map((value) => `"${value.replace(/"/g, '""')}"`).join(',')).join('\n');
            const link = document.createElement('a');
            link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
            link.download = `${document.body.dataset.financeScreen ?? 'finance'}-${today()}.csv`;
            link.click();
            URL.revokeObjectURL(link.href);
            toast('Finance data exported.', 'success');
        };

        const openFinanceRowDetails = (row) => {
            const headerNodes = row.closest('table')?.querySelectorAll('thead th') ?? [];
            const headers = [...headerNodes].map((cell) => cell.textContent.replace(/\s+/g, ' ').trim());
            const values = [...row.querySelectorAll('td')].map((cell) => cell.textContent.replace(/\s+/g, ' ').trim());
            const details = headers.map((header, index) => header && values[index] ? `<div class="finance-detail-row"><strong>${escapeHtml(header)}</strong><span>${escapeHtml(values[index])}</span></div>` : '').join('');
            createModal('Finance record details', `<div class="finance-detail-list">${details || '<p class="modal-copy">No detail fields are available for this record.</p>'}</div>`);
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
