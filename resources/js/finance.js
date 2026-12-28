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
            if (message.includes('account detail')) {
                openAccountEditor(button).catch((error) => toast(error.message, 'error'));
                return;
            }
            if (message.includes('category editor')) {
                openFeeCategoryEditor(button).catch((error) => toast(error.message, 'error'));
                return;
            }
            if (message.includes('invoice import')) {
                openInvoiceImport();
                return;
            }
            if (message.includes('refund review')) {
                openRefundReview(button).catch((error) => toast(error.message, 'error'));
                return;
            }
            if (message.includes('refund approved')) {
                approveRefund(button);
                return;
            }
            if (message.includes('scholarship approval')) {
                document.querySelectorAll('[data-finance-row]').forEach((row) => {
                    row.hidden = !row.dataset.status?.includes('pending');
                });
                return;
            }
            if (message.includes('scholarship detail')) {
                openScholarshipReview(button);
                return;
            }
            if (message.includes('fee structure editor')) {
                openStructureEditor(button).catch((error) => toast(error.message, 'error'));
                return;
            }
            if (message.includes('bulk publish')) {
                bulkPublishStructures(button).catch((error) => toast(error.message, 'error'));
                return;
            }
            if (message.includes('transaction matching')) {
                openReconciliationMatcher(button).catch((error) => toast(error.message, 'error'));
                return;
            }
            if (message.includes('expense detail')) {
                openAccountingDetail(button, 'expense').catch((error) => toast(error.message, 'error'));
                return;
            }
            if (message.includes('income entry')) {
                openAccountingDetail(button, 'income').catch((error) => toast(error.message, 'error'));
                return;
            }
            if (message.includes('expense approval')) {
                openAccountingQueue('expense').catch((error) => toast(error.message, 'error'));
                return;
            }
            if (message.includes('income draft')) {
                openCreateAction('income').catch((error) => toast(error.message, 'error'));
                return;
            }
            if (message.includes('category breakdown')) {
                openCategoryBreakdown().catch((error) => toast(error.message, 'error'));
                return;
            }
            if (message.includes('ledger filters')) {
                openLedgerFilters();
                return;
            }
            if (message.includes('class reminder list')) {
                openFinanceRowDetails(button.closest('tr'));
                return;
            }
            if (message.includes('reconciliation saved')) {
                openReconciliationImport();
                return;
            }
            if (message.includes('pending filter')) {
                document.querySelectorAll('[data-finance-row]').forEach((row) => {
                    row.hidden = !row.dataset.status?.includes('pending');
                });
                return;
            }
            if (message.includes('report filters')) {
                applyReportFilters();
                return;
            }
            if (message.includes('download') || message.includes('export')) {
                downloadFinanceReport(button);
                return;
            }
            if (message.includes('custom report') || message.includes('schedule')) {
                window.location.assign('/reports/export#schedule-report');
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
                const filterQuery = document.body.dataset.financeFilterQuery ? `?${document.body.dataset.financeFilterQuery}` : '';
                const payload = await apiRequest(`${endpoint}${filterQuery}`, { method: 'GET' });
                const rows = listData(payload);
                downloadCsv('finance-' + endpoint.split('/').pop() + '-' + today() + '.csv', rows.length ? rows : [payload]);
                toast('Finance report downloaded.', 'success');
            } catch (error) {
                toast(error.message, 'error');
            } finally {
                restore();
            }
        };

        const applyReportFilters = () => {
            const filter = document.querySelector('.finance-report-filter');
            if (!filter) return;
            const values = [...filter.querySelectorAll('input, select')]
                .map((field) => [field.name || field.closest('label')?.firstChild?.textContent?.trim().toLowerCase().replaceAll(' ', '_'), field.value])
                .filter(([name, value]) => name && value && !value.toLowerCase().startsWith('all'));
            document.body.dataset.financeFilterQuery = new URLSearchParams(values).toString();
            toast('Report filters applied to the next export.', 'success');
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
        const optionMarkup = (options, selectedValue = '') => options.map((option) => `<option value="${escapeHtml(option.value)}"${String(option.value) === String(selectedValue) ? ' selected' : ''}>${escapeHtml(option.label)}</option>`).join('');

        const openCreateForm = ({ title, path, fields, transform = (values) => values, successMessage, method = 'POST', submitLabel = 'Save' }) => {
            const content = `<form class="finance-form" data-finance-create-form>${fields.map((field) => {
                const required = field.required ? ' required' : '';
                const value = field.value ?? '';
                if (field.type === 'select') {
                    return `<label>${escapeHtml(field.label)}<select name="${escapeHtml(field.name)}"${required}><option value="">Select ${escapeHtml(field.label.toLowerCase())}</option>${optionMarkup(field.options ?? [], value)}</select></label>`;
                }
                if (field.type === 'textarea') {
                    return `<label>${escapeHtml(field.label)}<textarea name="${escapeHtml(field.name)}" rows="3"${required} placeholder="${escapeHtml(field.placeholder ?? '')}">${escapeHtml(value)}</textarea></label>`;
                }

                return `<label>${escapeHtml(field.label)}<input name="${escapeHtml(field.name)}" type="${escapeHtml(field.type ?? 'text')}" value="${escapeHtml(value)}"${field.min !== undefined ? ` min="${escapeHtml(field.min)}"` : ''}${field.step !== undefined ? ` step="${escapeHtml(field.step)}"` : ''}${required} placeholder="${escapeHtml(field.placeholder ?? '')}"></label>`;
            }).join('')}<p class="form-error" data-finance-form-error hidden></p><div class="ui-modal__actions"><button class="ui-button ui-button--outline" type="button" data-finance-modal-close>Cancel</button><button class="ui-button ui-button--primary" type="submit">${escapeHtml(submitLabel)}</button></div></form>`;
            const modal = createModal(title, content);
            const form = modal.querySelector('[data-finance-create-form]');
            const error = form.querySelector('[data-finance-form-error]');
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const submit = form.querySelector('button[type="submit"]');
                const restoreSubmit = setButtonLoading(submit, 'Saving…');
                error.hidden = true;
                try {
                    await apiRequest(path, { method, body: JSON.stringify(transform(Object.fromEntries(new FormData(form)))) });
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
                const [students, structures] = await Promise.all([apiRequest('/students?per_page=100&status=active'), apiRequest('/fee-structures')]);
                openCreateForm({
                    title: 'Generate invoice',
                    path: '/fee-invoices/generate',
                    transform: (values) => ({ ...values, items: [{ description: 'Invoice charge', amount: values.subtotal }] }),
                    fields: [
                        { name: 'student_id', label: 'Student', type: 'select', required: true, options: students.map((student) => ({ value: student.id, label: `${student.first_name ?? ''} ${student.last_name ?? ''} · ${student.admission_number ?? ''}`.trim() })) },
                        { name: 'fee_structure_id', label: 'Fee structure', type: 'select', options: listData(structures).map((structure) => ({ value: structure.id, label: `${structure.name} · ${structure.status}` })) },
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

        const openAccountEditor = async (button) => {
            const [accounts, groups] = await Promise.all([
                apiRequest(`/finance/accounts?search=${encodeURIComponent(button.dataset.accountCode ?? '')}&per_page=100`),
                apiRequest('/finance/account-groups'),
            ]);
            const account = listData(accounts).find((item) => String(item.id) === String(button.dataset.accountId));
            if (!account) throw new Error('The account could not be found in this workspace.');
            openCreateForm({
                title: `Edit account · ${account.code}`,
                path: `/finance/accounts/${account.id}`,
                method: 'PUT',
                submitLabel: 'Update account',
                successMessage: 'Account updated successfully.',
                fields: [
                    { name: 'account_group_id', label: 'Account group', type: 'select', required: true, value: account.group?.id, options: listData(groups).map((group) => ({ value: group.id, label: `${group.name} (${group.code})` })) },
                    { name: 'name', label: 'Account name', required: true, value: account.name },
                    { name: 'code', label: 'Account code', required: true, value: account.code },
                    { name: 'description', label: 'Description', type: 'textarea', value: account.description },
                    { name: 'is_active', label: 'Active', type: 'select', value: account.is_active ? '1' : '0', options: [{ value: '1', label: 'Active' }, { value: '0', label: 'Inactive' }] },
                ],
                transform: (values) => ({ ...values, is_active: values.is_active === '1' }),
            });
        };

        const openFeeCategoryEditor = async (button) => {
            const categories = listData(await apiRequest('/fee-categories'));
            const category = categories.find((item) => String(item.id) === String(button.dataset.categoryId));
            if (!category) throw new Error('The fee category could not be found in this workspace.');
            openCreateForm({
                title: `Edit category · ${category.name}`,
                path: `/fee-categories/${category.id}`,
                method: 'PUT',
                submitLabel: 'Update category',
                successMessage: 'Fee category updated successfully.',
                fields: [
                    { name: 'name', label: 'Fee name', required: true, value: category.name },
                    { name: 'code', label: 'Code', required: true, value: category.code },
                    { name: 'description', label: 'Description', type: 'textarea', value: category.description },
                    { name: 'is_active', label: 'Status', type: 'select', value: category.is_active ? '1' : '0', options: [{ value: '1', label: 'Active' }, { value: '0', label: 'Inactive' }] },
                ],
                transform: (values) => ({ ...values, is_active: values.is_active === '1' }),
            });
        };

        const openInvoiceImport = () => {
            const modal = createModal('Import invoices', '<form class="finance-form" data-finance-import-form><p class="modal-copy">Paste one invoice per line using <code>student_id,invoice_number,due_date,description,amount</code>. The import validates every row through the same invoice-generation API.</p><label>CSV rows<textarea name="rows" rows="8" required placeholder="12,INV-1001,2026-12-31,Tuition,25000"></textarea></label><p class="form-error" data-finance-form-error hidden></p><div class="ui-modal__actions"><button class="ui-button ui-button--outline" type="button" data-finance-modal-close>Cancel</button><button class="ui-button ui-button--primary" type="submit">Import invoices</button></div></form>');
            const form = modal.querySelector('[data-finance-import-form]');
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const submit = form.querySelector('[type="submit"]');
                const error = form.querySelector('[data-finance-form-error]');
                const restore = setButtonLoading(submit, 'Importing…');
                try {
                    const rows = form.elements.rows.value.split(/\r?\n/).map((line) => line.trim()).filter(Boolean).filter((line) => !line.toLowerCase().startsWith('student_id,'));
                    if (!rows.length) throw new Error('Add at least one invoice row.');
                    const failures = [];
                    for (const [index, row] of rows.entries()) {
                        const [studentId, invoiceNumber, dueDate, description, amount] = row.split(',').map((value) => value.trim());
                        if (!studentId || !dueDate || !description || !amount) {
                            failures.push(`Row ${index + 1}: student_id, due_date, description and amount are required.`);
                            continue;
                        }
                        try {
                            await apiRequest('/fee-invoices/generate', { method: 'POST', body: JSON.stringify({ student_id: Number(studentId), invoice_number: invoiceNumber || undefined, due_date: dueDate, items: [{ description, amount }], status: 'issued' }) });
                        } catch (requestError) {
                            failures.push(`Row ${index + 1}: ${requestError.message}`);
                        }
                    }
                    if (failures.length) throw new Error(`${rows.length - failures.length} imported. ${failures.join(' ')}`);
                    closeModal(modal);
                    toast(`${rows.length} invoice(s) imported successfully.`, 'success');
                    window.setTimeout(() => window.location.reload(), 650);
                } catch (requestError) {
                    error.textContent = requestError.message;
                    error.hidden = false;
                    restore();
                }
            });
        };

        const approveRefund = async (button) => {
            const restore = setButtonLoading(button, 'Approving…');
            try {
                const refund = await apiRequest(`/refund-requests/${button.dataset.refundRequestId}/approve`, { method: 'POST' });
                if (refund.status === 'pending' && refund.id) {
                    await apiRequest(`/refunds/${refund.id}/process`, { method: 'POST' });
                }
                toast('Refund approved and processed.', 'success');
                window.setTimeout(() => window.location.reload(), 650);
            } catch (error) {
                toast(error.message, 'error');
                restore();
            }
        };

        const openRefundReview = async (button) => {
            const modal = createModal('Refund review', '<div class="ui-state ui-state--loading ui-loading-state ui-loading-state--card">Loading refund details…</div>');
            try {
                const requests = listData(await apiRequest('/refund-requests?per_page=100'));
                const request = requests.find((item) => String(item.id) === String(button.dataset.refundRequestId));
                if (!request) throw new Error('The refund request could not be found.');
                const status = request.status ?? request.refund?.status ?? 'pending';
                const actions = status === 'pending' ? `<div class="ui-modal__actions"><button class="ui-button ui-button--primary" type="button" data-refund-review-approve>Approve refund</button></div>` : '';
                modal.querySelector('.ui-modal__dialog').insertAdjacentHTML('beforeend', `<div class="finance-detail-list"><div class="finance-detail-row"><strong>Request</strong><span>RR-${escapeHtml(request.id)}</span></div><div class="finance-detail-row"><strong>Student</strong><span>${escapeHtml(request.payment?.student?.name ?? '—')}</span></div><div class="finance-detail-row"><strong>Amount</strong><span>${escapeHtml(request.amount ?? request.amount_minor ?? '—')} ${escapeHtml(request.currency ?? '')}</span></div><div class="finance-detail-row"><strong>Reason</strong><span>${escapeHtml(request.reason)}</span></div><div class="finance-detail-row"><strong>Status</strong><span>${escapeHtml(status)}</span></div></div>${actions}`);
                const approveAction = modal.querySelector('[data-refund-review-approve]');
                if (approveAction) {
                    approveAction.dataset.refundRequestId = request.id;
                    approveAction.addEventListener('click', () => approveRefund(approveAction));
                }
            } catch (error) {
                modal.querySelector('.ui-modal__dialog').insertAdjacentHTML('beforeend', `<p class="form-error">${escapeHtml(error.message)}</p>`);
            }
        };

        const openScholarshipReview = (button) => {
            const status = (button.dataset.scholarshipStatus ?? '').toLowerCase();
            const actions = status === 'pending' ? '<div class="ui-modal__actions"><button class="ui-button ui-button--primary" type="button" data-scholarship-review="approved">Approve</button><button class="ui-button ui-button--outline" type="button" data-scholarship-review="rejected">Reject</button></div>' : '';
            const modal = createModal('Scholarship review', `<div class="finance-detail-list"><div class="finance-detail-row"><strong>Student</strong><span>${escapeHtml(button.dataset.scholarshipStudent)}</span></div><div class="finance-detail-row"><strong>Scholarship</strong><span>${escapeHtml(button.dataset.scholarshipName)}</span></div><div class="finance-detail-row"><strong>Eligibility</strong><span>${escapeHtml(button.dataset.scholarshipEligibility)}</span></div><div class="finance-detail-row"><strong>Discount</strong><span>${escapeHtml(button.dataset.scholarshipDiscount)}</span></div><div class="finance-detail-row"><strong>Status</strong><span>${escapeHtml(button.dataset.scholarshipStatus)}</span></div></div>${actions}`);
            modal.querySelectorAll('[data-scholarship-review]').forEach((action) => action.addEventListener('click', async () => {
                action.disabled = true;
                try {
                    await apiRequest(`/scholarships/${button.dataset.scholarshipId}/review`, { method: 'POST', body: JSON.stringify({ status: action.dataset.scholarshipReview }) });
                    closeModal(modal);
                    toast(`Scholarship ${action.dataset.scholarshipReview}.`, 'success');
                    window.setTimeout(() => window.location.reload(), 650);
                } catch (error) {
                    action.disabled = false;
                    toast(error.message, 'error');
                }
            }));
        };

        const openStructureEditor = async (button) => {
            const structures = listData(await apiRequest('/fee-structures'));
            const structure = structures.find((item) => String(item.id) === String(button.dataset.structureId));
            if (!structure) throw new Error('The fee structure could not be found.');
            openCreateForm({
                title: `Edit structure · ${structure.name}`,
                path: `/fee-structures/${structure.id}`,
                method: 'PUT',
                submitLabel: 'Update structure',
                successMessage: 'Fee structure updated successfully.',
                fields: [
                    { name: 'name', label: 'Structure name', required: true, value: structure.name },
                    { name: 'code', label: 'Structure code', required: true, value: structure.code },
                    { name: 'billing_cycle', label: 'Billing cycle', type: 'select', required: true, value: structure.billing_cycle, options: [{ value: 'monthly', label: 'Monthly' }, { value: 'term', label: 'Term' }, { value: 'annual', label: 'Annual' }] },
                    { name: 'status', label: 'Status', type: 'select', required: true, value: structure.status, options: [{ value: 'draft', label: 'Draft' }, { value: 'published', label: 'Published' }] },
                ],
            });
        };

        const bulkPublishStructures = async (button) => {
            const structures = listData(await apiRequest('/fee-structures'));
            const drafts = structures.filter((structure) => structure.status === 'draft');
            if (!drafts.length) {
                toast('There are no draft fee structures to publish.', 'info');
                return;
            }
            if (!window.confirm(`Publish ${drafts.length} draft fee structure(s)?`)) return;
            const restore = setButtonLoading(button, 'Publishing…');
            try {
                for (const structure of drafts) await apiRequest(`/fee-structures/${structure.id}/publish`, { method: 'POST' });
                toast(`${drafts.length} fee structure(s) published.`, 'success');
                window.setTimeout(() => window.location.reload(), 650);
            } catch (error) {
                toast(error.message, 'error');
                restore();
            }
        };

        const openReconciliationMatcher = async (button) => {
            const records = listData(await apiRequest('/payments/reconciliation?per_page=100'));
            const row = button.closest('tr');
            const reference = row?.querySelector('td:nth-child(4)')?.textContent.trim();
            const record = records.find((item) => item.external_reference === reference);
            if (!record) throw new Error('The reconciliation transaction could not be found.');
            const payments = listData(await apiRequest('/payments?status=succeeded&per_page=100'));
            openCreateForm({
                title: 'Match bank transaction',
                path: `/payments/reconciliation/${record.id}/match`,
                successMessage: 'Reconciliation match saved.',
                fields: [{ name: 'payment_id', label: 'ERP payment', type: 'select', required: true, options: payments.map((payment) => ({ value: payment.id, label: `${payment.payment_number ?? payment.id} · ${payment.amount ?? ''}` })) }],
            });
        };

        const openAccountingDetail = async (button, type) => {
            const rows = listData(await apiRequest(`/finance/${type === 'expense' ? 'expenses' : 'income'}?per_page=100`));
            const row = button.closest('tr');
            const reference = row?.querySelector(type === 'expense' ? 'td:nth-child(5)' : 'td:nth-child(2)')?.textContent.trim();
            const record = rows.find((item) => (type === 'expense' ? item.expense_number : item.income_number) === reference);
            if (!record) throw new Error('The finance record could not be found.');
            const category = record.category?.name ?? 'Uncategorised';
            createModal(`${type === 'expense' ? 'Expense' : 'Income'} detail`, `<div class="finance-detail-list"><div class="finance-detail-row"><strong>Reference</strong><span>${escapeHtml(reference)}</span></div><div class="finance-detail-row"><strong>Category</strong><span>${escapeHtml(category)}</span></div><div class="finance-detail-row"><strong>Description</strong><span>${escapeHtml(record.description)}</span></div><div class="finance-detail-row"><strong>Amount</strong><span>${escapeHtml(record.amount)}</span></div><div class="finance-detail-row"><strong>Date</strong><span>${escapeHtml(record.expense_date ?? record.income_date ?? '—')}</span></div><div class="finance-detail-row"><strong>Status</strong><span>${escapeHtml(record.status)}</span></div></div>`);
        };

        const openAccountingQueue = async (type) => {
            const rows = listData(await apiRequest(`/finance/${type === 'expense' ? 'expenses' : 'income'}?status=${type === 'expense' ? 'pending' : 'draft'}&per_page=100`));
            const details = rows.map((record) => `<div class="finance-detail-row"><strong>${escapeHtml(record.expense_number ?? record.income_number)}</strong><span>${escapeHtml(record.amount)} · ${escapeHtml(record.status)}</span></div>`).join('');
            createModal(`${type === 'expense' ? 'Expense approvals' : 'Income drafts'}`, `<div class="finance-detail-list">${details || '<p class="modal-copy">No records are waiting in this queue.</p>'}</div>`);
        };

        const openCategoryBreakdown = async () => {
            const invoices = listData(await apiRequest('/fee-invoices?per_page=100'));
            const totals = new Map();
            invoices.forEach((invoice) => (invoice.items ?? []).forEach((item) => {
                const name = item.description ?? item.name ?? 'Other';
                totals.set(name, (totals.get(name) ?? 0) + Number(item.amount ?? 0));
            }));
            const categories = [...totals.entries()].map(([name, amount]) => ({ name, amount: amount.toFixed(2) }));
            const details = categories.map((category) => `<div class="finance-detail-row"><strong>${escapeHtml(category.name ?? category.category ?? 'Category')}</strong><span>${escapeHtml(category.amount ?? category.total ?? '—')}</span></div>`).join('');
            createModal('Fee collection by category', `<div class="finance-detail-list">${details || '<p class="modal-copy">No category totals are available.</p>'}</div>`);
        };

        const openLedgerFilters = () => {
            const modal = createModal('Filter ledger', '<form class="finance-form" data-ledger-filter-form><label>Date from<input type="date" name="date_from"></label><label>Date to<input type="date" name="date_to"></label><p class="form-error" data-finance-form-error hidden></p><div class="ui-modal__actions"><button class="ui-button ui-button--outline" type="button" data-finance-modal-close>Cancel</button><button class="ui-button ui-button--primary" type="submit">Apply filters</button></div></form>');
            modal.querySelector('form').addEventListener('submit', async (event) => {
                event.preventDefault();
                const form = event.currentTarget;
                const error = form.querySelector('[data-finance-form-error]');
                try {
                    const values = Object.fromEntries(new FormData(form));
                    const query = new URLSearchParams(Object.entries(values).filter(([, value]) => value));
                    const records = listData(await apiRequest(`/finance/general-ledger?${query.toString()}`));
                    const details = records.slice(0, 100).map((record) => `<div class="finance-detail-row"><strong>${escapeHtml(record.entry?.entry_number ?? 'Entry')}</strong><span>${escapeHtml(record.description)} · Debit ${escapeHtml(record.debit)} · Credit ${escapeHtml(record.credit)}</span></div>`).join('');
                    form.outerHTML = `<div class="finance-detail-list">${details || '<p class="modal-copy">No ledger entries match these filters.</p>'}</div>`;
                } catch (requestError) {
                    error.textContent = requestError.message;
                    error.hidden = false;
                }
            });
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
