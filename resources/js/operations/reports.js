(() => {
    const reportRoot = document.querySelector('[data-report-center]');
    const settingsRoot = document.querySelector('[data-settings-center]');
    if (!reportRoot && !settingsRoot) return;

    const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

    if (reportRoot) {
        const modal = reportRoot.querySelector('[data-report-modal]');
        const openPreview = () => {
            if (!modal) return;
            modal.hidden = false;
            document.body.classList.add('is-modal-open');
            modal.querySelector('[data-report-close]')?.focus();
        };
        const closePreview = () => {
            if (!modal) return;
            modal.hidden = true;
            document.body.classList.remove('is-modal-open');
        };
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
            const lines = [...reportRoot.querySelectorAll('table tbody tr')]
                .filter((row) => !row.hidden && row.cells.length > 1)
                .map((row) => [...row.cells].map((cell) => `"${cell.textContent.trim().replaceAll('"', '""')}"`).join(','));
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
        settingsRoot.querySelector('[data-settings-save]')?.addEventListener('click', () => {
            const target = saveForm?.getAttribute('action') ? saveForm : settingsRoot.querySelector('form[method="POST"][action]');
            if (target) {
                target.requestSubmit();
                return;
            }
            toast('Nothing to save on this screen.');
        });
        settingsRoot.querySelectorAll('[data-settings-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.settingsToast)));
    }
})();
