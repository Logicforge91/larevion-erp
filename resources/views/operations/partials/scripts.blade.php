<script>
    (() => {
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'operations-toast';
            node.setAttribute('role', 'status');
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2600);
        };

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
            const key = `larevion-operation-draft:${window.location.pathname}`;
            try {
                sessionStorage.setItem(key, JSON.stringify(Object.fromEntries(new FormData(recordForm))));
                toast('Draft saved in this browser.');
            } catch {
                toast('Draft could not be saved in this browser.');
            }
        }));

        const list = document.querySelector('[data-operations-list]');
        const rows = [...document.querySelectorAll('[data-operations-row]')];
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
            if (selectAll) selectAll.checked = visibleChecks.length > 0 && visibleChecks.every((checkbox) => checkbox.checked);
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
            filteredRows = rows.filter((row) => (!query || row.dataset.search.includes(query)) && (!selectedStatus || row.dataset.status === selectedStatus));
            currentPage = 1;
            if (reset) reset.hidden = !query && !selectedStatus;
            renderPage();
        };
        search?.addEventListener('input', filterRows);
        status?.addEventListener('change', filterRows);
        pageSize?.addEventListener('change', () => { currentPage = 1; renderPage(); });
        previousPage?.addEventListener('click', () => { currentPage -= 1; renderPage(); });
        nextPage?.addEventListener('click', () => { currentPage += 1; renderPage(); });
        reset?.addEventListener('click', () => { if (search) search.value = ''; if (status) status.value = ''; filterRows(); });
        selectAll?.addEventListener('change', () => {
            rowChecks.filter((checkbox) => !checkbox.closest('[data-operations-row]')?.hidden).forEach((checkbox) => { checkbox.checked = selectAll.checked; });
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
                const confirmed = await window.LarevionUI.confirm({ heading: `Delete ${selected.length} selected records?`, message: 'This action cannot be undone.', action: 'Delete records', danger: true });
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
            }).catch((error) => toast(error.message)).finally(() => { event.target.value = ''; });
        });
        list?.querySelector('[data-operations-export]')?.addEventListener('click', () => {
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
            const rows = [
                ...headers.map((column) => ({ label: column.label, value: String(record[column.key] ?? '—') })),
                ...extraKeys.map((key) => ({ label: key.replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()), value: String(record[key] ?? '—') })),
            ].filter((entry) => entry.value && entry.value !== '—' || entry.label === 'Status');
            if (recordDialog) {
                recordDialog.querySelector('[data-record-title]').textContent = record.name || 'Record details';
                recordDialog.querySelector('[data-record-eyebrow]').textContent = record.status || 'Record';
                recordDialog.querySelector('[data-record-rows]').replaceChildren(...rows.map((entry) => {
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
                toast(rows.map((entry) => `${entry.label}: ${entry.value}`).join(' · ') || 'No record details available.');
            }
        };
        document.querySelectorAll('[data-operations-view]').forEach((button) => button.addEventListener('click', () => openRecord(button.closest('[data-operations-row]'))));
        document.querySelectorAll('[data-operations-more]').forEach((button) => button.addEventListener('click', () => openRecord(button.closest('[data-operations-row]'))));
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
</script>

<script>
    (() => {
        const reportRoot = document.querySelector('[data-report-center]');
        const settingsRoot = document.querySelector('[data-settings-center]');
        if (!reportRoot && !settingsRoot) return;

        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'operations-toast';
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2600);
        };

        const setBusy = (button, busy, label) => {
            if (!button) return;
            if (busy) {
                button.dataset.originalLabel = button.innerHTML;
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                button.textContent = label;
            } else {
                button.disabled = false;
                button.removeAttribute('aria-busy');
                if (button.dataset.originalLabel) button.innerHTML = button.dataset.originalLabel;
            }
        };

        if (reportRoot) {
            const modal = reportRoot.querySelector('[data-report-modal]');
            const openPreview = () => { if (modal) { modal.hidden = false; document.body.classList.add('is-modal-open'); modal.querySelector('[data-report-close]')?.focus(); } };
            const closePreview = () => { if (modal) { modal.hidden = true; document.body.classList.remove('is-modal-open'); } };
            reportRoot.querySelectorAll('[data-report-preview]').forEach((button) => button.addEventListener('click', openPreview));
            reportRoot.querySelectorAll('[data-report-close]').forEach((button) => button.addEventListener('click', closePreview));
            reportRoot.querySelector('[data-report-print]')?.addEventListener('click', () => window.print());
            document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && modal && !modal.hidden) closePreview(); });

            reportRoot.querySelectorAll('[data-report-export]').forEach((button) => button.addEventListener('click', () => {
                const format = (button.dataset.reportExport || 'CSV').toUpperCase();
                if (format === 'PDF') {
                    openPreview();
                    window.setTimeout(() => window.print(), 150);
                    return;
                }
                const lines = [...reportRoot.querySelectorAll('table tbody tr')].filter((row) => !row.hidden && row.cells.length > 1).map((row) => [...row.cells].map((cell) => `"${cell.textContent.trim().replaceAll('"', '""')}"`).join(','));
                if (!lines.length) { toast('There are no report rows to export.'); return; }
                const headers = [...reportRoot.querySelectorAll('table thead th')].map((cell) => `"${cell.textContent.trim().replaceAll('"', '""')}"`).join(',');
                const link = document.createElement('a');
                link.href = URL.createObjectURL(new Blob([[headers, ...lines].join('\n')], { type: 'text/csv' }));
                link.download = 'school-report.csv';
                link.click();
                URL.revokeObjectURL(link.href);
            }));

            const filterForm = reportRoot.querySelector('[data-report-filters]');
            const filterCount = reportRoot.querySelector('[data-filter-count]');
            const reportRows = [...reportRoot.querySelectorAll('[data-report-row]')];
            const reportRowCount = reportRoot.querySelector('[data-report-row-count]');
            const reportFooterCount = reportRoot.querySelector('[data-report-footer-count]');
            const reportEmpty = reportRoot.querySelector('[data-report-empty]');
            const updateFilterCount = () => {
                const selected = [...reportRoot.querySelectorAll('[data-report-filter]')].filter((field) => field.value).length;
                if (filterCount) filterCount.textContent = `${selected} filters`;
            };
            filterForm?.addEventListener('submit', (event) => {
                event.preventDefault();
                if (!filterForm.reportValidity()) return;
                updateFilterCount();
                const from = reportRoot.querySelector('[data-report-filter="date_from"]')?.value;
                const to = reportRoot.querySelector('[data-report-filter="date_to"]')?.value;
                const fromTime = from ? new Date(`${from}T00:00:00`).getTime() : null;
                const toTime = to ? new Date(`${to}T23:59:59`).getTime() : null;
                let visible = 0;
                reportRoot.querySelectorAll('table tbody tr').forEach((row) => {
                    if (row.cells.length <= 1) { row.hidden = false; return; }
                    const runTime = Date.parse(row.cells[3]?.textContent.trim().replace(/^(\d{2}) ([A-Za-z]{3}) (\d{4})$/, '$2 $1, $3') || '');
                    const matches = Number.isNaN(runTime) || ((fromTime === null || runTime >= fromTime) && (toTime === null || runTime <= toTime));
                    row.hidden = !matches;
                    if (matches) visible += 1;
                });
                const matchNote = filterForm.closest('section')?.parentElement?.querySelector('.operations-report-table-card .module-card__heading p');
                if (matchNote) matchNote.textContent = `${visible} reports match the current scope.`;
                toast(`Report filtered — ${visible} row${visible === 1 ? '' : 's'} shown`);
            });
            reportRoot.querySelectorAll('[data-report-reset]').forEach((button) => button.addEventListener('click', () => {
                filterForm?.reset();
                updateFilterCount();
                reportRows.forEach((row) => { row.hidden = false; });
                if (reportRowCount) reportRowCount.textContent = reportRows.length;
                if (reportFooterCount) reportFooterCount.textContent = reportRows.length;
                if (reportEmpty) reportEmpty.hidden = true;
                toast('Report filters reset');
            }));
            reportRoot.querySelectorAll('[data-report-filter]').forEach((field) => field.addEventListener('change', updateFilterCount));
        }

        if (settingsRoot) {
            let dirty = false;
            const settingsForm = settingsRoot.querySelector('[data-settings-form]');
            const screenFormSelectors = {
                profile: '#school-profile-form',
                branding: 'form[action*="/settings/branding"]',
                branches: 'form[action*="/settings/branches"]',
                academic: 'form[action*="/settings/academic"]',
                general: 'form[action*="/settings/general"]',
                notifications: 'form[action*="/settings/notifications"]',
                security: 'form[action*="/settings/security"]',
            };
            const saveForm = screenFormSelectors[settingsRoot.dataset.settingsScreen]
                ? settingsRoot.querySelector(screenFormSelectors[settingsRoot.dataset.settingsScreen])
                : null;
            const markDirty = () => { dirty = true; };
            settingsRoot.querySelectorAll('[data-unsaved-field], [data-settings-toggle]').forEach((field) => field.addEventListener('change', markDirty));
            settingsRoot.querySelectorAll('[data-unsaved-field]').forEach((field) => field.addEventListener('input', markDirty));
            window.addEventListener('beforeunload', (event) => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
            const finishSave = (button, message) => { setBusy(button, true, 'Saving…'); window.setTimeout(() => { dirty = false; setBusy(button, false); toast(message); }, 550); };
            settingsRoot.querySelector('[data-settings-save]')?.addEventListener('click', (event) => {
                const target = saveForm?.getAttribute('action')
                    ? saveForm
                    : settingsRoot.querySelector('form[method="POST"][action]');
                if (target) {
                    target.requestSubmit();
                    return;
                }
                toast('Nothing to save on this screen.');
            });
            settingsRoot.querySelectorAll('[data-settings-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.settingsToast)));
        }
    })();
</script>
