<script>
    (() => {
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'operations-toast';
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2600);
        };

        document.querySelectorAll('[data-operations-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.operationsToast)));
        document.querySelector('[data-operations-print]')?.addEventListener('click', () => window.print());

        document.querySelector('[data-operations-form]')?.addEventListener('submit', (event) => {
            event.preventDefault();
            toast('Changes saved to the demo activity history');
        });

        const rows = [...document.querySelectorAll('[data-operations-row]')];
        const search = document.querySelector('[data-operations-search]');
        const status = document.querySelector('[data-operations-status]');
        const count = document.querySelector('[data-operations-count]');
        const footerCount = document.querySelector('[data-operations-footer-count]');
        const empty = document.querySelector('[data-operations-empty]');

        const filterRows = () => {
            const query = search?.value.toLowerCase().trim() || '';
            const selectedStatus = status?.value.toLowerCase().trim() || '';
            let visible = 0;
            rows.forEach((row) => {
                const matchesSearch = !query || row.dataset.search.includes(query);
                const matchesStatus = !selectedStatus || row.dataset.status.includes(selectedStatus);
                const isVisible = matchesSearch && matchesStatus;
                row.hidden = !isVisible;
                if (isVisible) visible += 1;
            });
            if (count) count.textContent = visible;
            if (footerCount) footerCount.textContent = visible;
            if (empty) empty.hidden = visible !== 0;
        };
        search?.addEventListener('input', filterRows);
        status?.addEventListener('change', filterRows);

        document.querySelectorAll('[data-operations-workflow]').forEach((button) => button.addEventListener('click', () => {
            const steps = [...document.querySelectorAll('[data-operations-stepper] .operations-step')];
            const current = steps.findIndex((step) => step.classList.contains('is-current'));
            if (current >= 0 && current < steps.length - 1) {
                steps[current].classList.remove('is-current');
                steps[current].classList.add('is-complete');
                steps[current + 1].classList.add('is-current');
                button.innerHTML = current + 2 === steps.length ? 'Complete workflow' : 'Continue to review <svg class="icon icon-sm"><use href="#icon-arrow"/></svg>';
                toast(`${steps[current + 1].querySelector('strong').textContent} step opened`);
            } else {
                toast('Workflow completed in the demo');
            }
        }));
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
                const format = button.dataset.reportExport;
                setBusy(button, true, 'Preparing…');
                window.setTimeout(() => { setBusy(button, false); toast(`${format} export prepared with current filters`); }, 550);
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
                toast('Report preview refreshed with current filters');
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
            reportRoot.querySelector('[data-report-save]')?.addEventListener('click', () => toast('Report view saved to your workspace'));
            reportRoot.querySelectorAll('[data-report-filter]').forEach((field) => field.addEventListener('change', updateFilterCount));
        }

        if (settingsRoot) {
            let dirty = false;
            const settingsForm = settingsRoot.querySelector('[data-settings-form]');
            const markDirty = () => { dirty = true; };
            settingsRoot.querySelectorAll('[data-unsaved-field], [data-settings-toggle]').forEach((field) => field.addEventListener('change', markDirty));
            settingsRoot.querySelectorAll('[data-unsaved-field]').forEach((field) => field.addEventListener('input', markDirty));
            window.addEventListener('beforeunload', (event) => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
            const finishSave = (button, message) => { setBusy(button, true, 'Saving…'); window.setTimeout(() => { dirty = false; setBusy(button, false); toast(message); }, 550); };
            settingsForm?.addEventListener('submit', (event) => { event.preventDefault(); if (!settingsForm.reportValidity()) return; finishSave(settingsForm.querySelector('button[type=submit]'), 'Settings saved to the audit history'); });
            settingsRoot.querySelector('[data-settings-save]')?.addEventListener('click', (event) => finishSave(event.currentTarget, 'Settings saved to the audit history'));
            settingsRoot.querySelector('[data-settings-draft]')?.addEventListener('click', (event) => { dirty = false; finishSave(event.currentTarget, 'Settings saved as a draft'); });
            settingsRoot.querySelector('[data-permission-copy]')?.addEventListener('click', () => toast('Teacher permission configuration copied'));
            settingsRoot.querySelector('[data-permission-save]')?.addEventListener('click', (event) => finishSave(event.currentTarget, 'Permission matrix saved'));
            settingsRoot.querySelectorAll('[data-settings-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.settingsToast)));
        }
    })();
</script>
