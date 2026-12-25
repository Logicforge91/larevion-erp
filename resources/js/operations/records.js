import { debounce } from '../api-client.js';

(() => {
    const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

    document.querySelectorAll('[data-operations-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.operationsToast)));
    document.querySelector('[data-operations-print]')?.addEventListener('click', () => window.print());

    const recordForm = document.querySelector('[data-operations-form]');
    document.querySelector('[data-operations-scroll-form]')?.addEventListener('click', () => {
        recordForm?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        recordForm?.querySelector('input, select, textarea')?.focus();
    });
    document.querySelectorAll('[data-operations-action]').forEach((button) => button.addEventListener('click', () => {
        const form = document.querySelector('[data-operations-form]');
        if (form) {
            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            form.querySelector('input, select, textarea')?.focus();
            return;
        }
        const list = document.querySelector('[data-operations-list]');
        list?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        (document.querySelector('[data-operations-search]') || list)?.focus?.();
    }));

    document.querySelectorAll('[data-operations-draft]').forEach((button) => button.addEventListener('click', () => {
        if (!recordForm?.reportValidity()) return;
        const key = `edunexa-operation-draft:${window.location.pathname}`;
        try {
            sessionStorage.setItem(key, JSON.stringify(Object.fromEntries(new FormData(recordForm))));
            toast('Draft saved in this browser.');
        } catch {
            toast('Draft could not be saved in this browser.');
        }
    }));

    const list = document.querySelector('[data-operations-list]');
    const rows = [...document.querySelectorAll('[data-operations-row]')];
    const rowSearchText = new WeakMap();
    const searchableValues = (value) => {
        if (Array.isArray(value)) return value.flatMap(searchableValues);
        if (value && typeof value === 'object') return Object.values(value).flatMap(searchableValues);
        return value === null || value === undefined ? [] : [String(value)];
    };
    rows.forEach((row) => {
        try {
            rowSearchText.set(row, searchableValues(JSON.parse(row.dataset.recordDetail || '{}')).join(' ').toLowerCase());
        } catch {
            rowSearchText.set(row, row.textContent.toLowerCase());
        }
    });
    const search = document.querySelector('[data-operations-search]');
    const status = document.querySelector('[data-operations-status]');
    const count = document.querySelector('[data-operations-count]');
    const footerCount = document.querySelector('[data-operations-footer-count]');
    const empty = document.querySelector('[data-operations-empty]');
    const selection = document.querySelector('[data-operations-selection]');
    const bulk = document.querySelector('[data-operations-bulk]');
    const selectAll = document.querySelector('[data-operations-select-all]');
    const rowChecks = [...document.querySelectorAll('[data-operations-select]')];
    const pageSize = document.querySelector('[data-operations-page-size]');
    const previousPage = document.querySelector('[data-operations-prev]');
    const nextPage = document.querySelector('[data-operations-next]');
    const pageButton = document.querySelector('[data-operations-page]');
    const reset = document.querySelector('[data-operations-reset]');
    const bulkForm = document.querySelector('[data-operations-bulk-form]');
    const bulkIds = document.querySelector('[data-operations-bulk-ids]');
    const bulkAction = document.querySelector('[data-operations-bulk-action]');
    const bulkStatus = document.querySelector('[data-operations-bulk-status]');
    let currentPage = 1;
    let filteredRows = rows;

    if (status) {
        const knownStatuses = new Set([...status.options].map((option) => option.value));
        [...new Set(rows.map((row) => row.dataset.status).filter(Boolean))].forEach((value) => {
            if (knownStatuses.has(value)) return;
            const option = document.createElement('option');
            option.value = value;
            option.textContent = value.replaceAll('-', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
            status.append(option);
        });
    }

    const updateSelection = () => {
        const selected = rowChecks.filter((checkbox) => checkbox.checked).length;
        if (selection) selection.textContent = `${selected} selected`;
        if (bulk) bulk.disabled = selected === 0;
        const visibleChecks = rowChecks.filter((checkbox) => !checkbox.closest('[data-operations-row]')?.hidden);
        if (selectAll) {
            selectAll.checked = visibleChecks.length > 0 && visibleChecks.every((checkbox) => checkbox.checked);
            selectAll.indeterminate = visibleChecks.some((checkbox) => checkbox.checked) && !selectAll.checked;
        }
    };

    const renderPage = () => {
        const limit = Number(pageSize?.value || 10);
        const totalPages = Math.max(1, Math.ceil(filteredRows.length / limit));
        currentPage = Math.min(currentPage, totalPages);
        const first = (currentPage - 1) * limit;
        const pageRows = new Set(filteredRows.slice(first, first + limit));
        rows.forEach((row) => { row.hidden = !pageRows.has(row); });
        if (count) count.textContent = filteredRows.length;
        if (footerCount) footerCount.textContent = pageRows.size;
        if (empty) empty.hidden = filteredRows.length !== 0;
        if (previousPage) previousPage.disabled = currentPage === 1;
        if (nextPage) nextPage.disabled = currentPage >= totalPages;
        if (pageButton) pageButton.textContent = currentPage;
        updateSelection();
    };

    const filterRows = () => {
        const query = search?.value.toLowerCase().trim() || '';
        const selectedStatus = status?.value.toLowerCase().trim() || '';
        filteredRows = rows.filter((row) => (!query || rowSearchText.get(row).includes(query)) && (!selectedStatus || row.dataset.status === selectedStatus));
        currentPage = 1;
        if (reset) reset.hidden = !query && !selectedStatus;
        renderPage();
    };
    search?.addEventListener('input', debounce(filterRows, 180));
    status?.addEventListener('change', filterRows);
    pageSize?.addEventListener('change', () => { currentPage = 1; renderPage(); });
    previousPage?.addEventListener('click', () => { currentPage -= 1; renderPage(); });
    nextPage?.addEventListener('click', () => { currentPage += 1; renderPage(); });
    reset?.addEventListener('click', () => { if (search) search.value = ''; if (status) status.value = ''; filterRows(); });
    selectAll?.addEventListener('change', () => {
        rowChecks.filter((checkbox) => !checkbox.closest('[data-operations-row]')?.hidden).forEach((input) => { input.checked = selectAll.checked; });
        updateSelection();
    });
    rowChecks.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));
    bulk?.addEventListener('click', () => {
        if (!bulkForm) {
            toast(`${rowChecks.filter((checkbox) => checkbox.checked).length} records selected.`);
            return;
        }
        bulkForm.hidden = !bulkForm.hidden;
        if (!bulkForm.hidden) bulkForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
    bulkAction?.addEventListener('change', () => { if (bulkStatus) bulkStatus.hidden = bulkAction.value === 'delete'; });
    bulkForm?.addEventListener('submit', async (event) => {
        const selected = rowChecks.filter((checkbox) => checkbox.checked).map((checkbox) => checkbox.value);
        if (!selected.length) {
            event.preventDefault();
            toast('Select at least one record first.');
            return;
        }
        if (bulkIds) {
            bulkIds.replaceChildren(...selected.map((id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                return input;
            }));
        }
        if (bulkAction?.value === 'delete' && bulkForm.dataset.confirmed !== 'true') {
            event.preventDefault();
            const selectedNames = rowChecks
                .filter((checkbox) => checkbox.checked)
                .map((checkbox) => {
                    const row = checkbox.closest('[data-operations-row]');
                    return row?.querySelector('[data-operations-column="name"] strong')?.textContent.trim()
                        || row?.querySelector('td[data-operations-column]')?.textContent.trim();
                })
                .filter(Boolean);
            const preview = selectedNames.slice(0, 8).map((name) => `• ${name}`).join('\n');
            const remaining = selectedNames.length - Math.min(selectedNames.length, 8);
            const message = [
                'Review the records that will be permanently deleted:',
                preview,
                remaining > 0 ? `• and ${remaining} more record${remaining === 1 ? '' : 's'}` : '',
                'This action cannot be undone.',
            ].filter(Boolean).join('\n');
            const confirmed = await window.EdunexaUI.confirm({ heading: `Delete ${selected.length} selected records?`, message, action: 'Delete records', danger: true });
            if (confirmed) {
                bulkForm.dataset.confirmed = 'true';
                bulkForm.requestSubmit();
            }
        }
    });
    list?.querySelector('[data-operations-filter]')?.addEventListener('click', (event) => {
        const button = event.currentTarget;
        const expanded = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', String(!expanded));
        status?.focus();
    });
    list?.querySelector('[data-operations-import]')?.addEventListener('change', (event) => {
        const file = event.target.files?.[0];
        if (!file) return;
        const formData = new FormData();
        formData.append('file', file);
        fetch(list.dataset.operationsImportUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '', Accept: 'application/json' },
            body: formData,
        }).then(async (response) => {
            if (response.ok) {
                window.location.reload();
                return;
            }
            const result = await response.json().catch(() => ({}));
            throw new Error(Object.values(result.errors ?? {}).flat().join(' ') || result.message || 'Import failed.');
        }).catch((error) => toast(error.message, 'error')).finally(() => { event.target.value = ''; });
    });
    document.querySelector('[data-operations-export]')?.addEventListener('click', () => {
        if (!filteredRows.length) { toast('There are no records to export.'); return; }
        const headers = [...list.querySelectorAll('thead th[data-operations-column]')].map((cell) => cell.textContent.trim());
        const values = filteredRows.map((row) => [...row.querySelectorAll('td[data-operations-column]')].map((cell) => cell.textContent.trim()));
        const csv = [headers, ...values].map((line) => line.map((value) => `"${value.replaceAll('"', '""')}"`).join(',')).join('\n');
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
        link.download = 'school-records.csv';
        link.click();
        URL.revokeObjectURL(link.href);
    });
    list?.querySelector('[data-operations-columns]')?.addEventListener('click', (event) => {
        const button = event.currentTarget;
        const hidden = list.querySelector('[data-operations-column]')?.classList.toggle('is-column-hidden');
        list.querySelectorAll('[data-operations-column]').forEach((cell) => cell.classList.toggle('is-column-hidden', hidden));
        button.setAttribute('aria-expanded', String(!hidden));
    });

    const recordDialog = document.getElementById('operations-record-dialog');
    const openRecord = (row) => {
        if (!row) return;
        let record = {};
        try { record = JSON.parse(row.dataset.recordDetail || '{}'); } catch { record = {}; }
        const headers = [...(row.closest('table')?.querySelectorAll('thead th[data-operations-column]') || [])]
            .map((cell) => ({ key: cell.dataset.operationsColumn, label: cell.textContent.trim() }))
            .filter((column) => column.key in record);
        const extraKeys = Object.keys(record).filter((key) => !headers.some((column) => column.key === key) && !['id', 'raw_status', 'can_disable', 'role_ids', 'role_slug'].includes(key));
        const detailRows = [
            ...headers.map((column) => ({ label: column.label, value: String(record[column.key] ?? '—') })),
            ...extraKeys.map((key) => ({ label: key.replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()), value: String(record[key] ?? '—') })),
        ].filter((entry) => (entry.value && entry.value !== '—') || entry.label === 'Status');
        if (recordDialog) {
            recordDialog.querySelector('[data-record-title]').textContent = record.name || 'Record details';
            recordDialog.querySelector('[data-record-eyebrow]').textContent = record.status || 'Record';
            recordDialog.querySelector('[data-record-rows]').replaceChildren(...detailRows.map((entry) => {
                const wrap = document.createElement('div');
                const dt = document.createElement('dt');
                const dd = document.createElement('dd');
                dt.textContent = entry.label;
                dd.textContent = entry.value;
                wrap.append(dt, dd);
                return wrap;
            }));
            if (typeof recordDialog.showModal === 'function' && !recordDialog.open) recordDialog.showModal();
            recordDialog.querySelector('[data-record-close]')?.focus();
        } else {
            toast(detailRows.map((entry) => `${entry.label}: ${entry.value}`).join(' · ') || 'No record details available.');
        }
    };
    document.querySelectorAll('[data-operations-view], [data-operations-more]').forEach((button) => button.addEventListener('click', () => openRecord(button.closest('[data-operations-row]'))));
    recordDialog?.querySelectorAll('[data-record-close]').forEach((button) => button.addEventListener('click', () => recordDialog.open && recordDialog.close()));
    recordDialog?.addEventListener('click', (event) => { if (event.target === recordDialog) recordDialog.close(); });
    renderPage();

    let dirty = false;
    document.querySelectorAll('[data-unsaved-form] input, [data-unsaved-form] select, [data-unsaved-form] textarea').forEach((field) => field.addEventListener('input', () => { dirty = true; }));
    window.addEventListener('beforeunload', (event) => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
    recordForm?.addEventListener('submit', (event) => {
        if (recordForm.getAttribute('action')) {
            dirty = false;
            return;
        }
        event.preventDefault();
        if (recordForm.reportValidity()) toast('This screen has no persistence endpoint configured yet.');
    });
})();
