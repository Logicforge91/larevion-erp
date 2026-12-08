<script>
    (() => {
        const toast = (message, tone = 'information') => {
            const node = document.createElement('div');
            node.className = `admission-toast admission-toast--${tone}`;
            node.textContent = message;
            document.body.appendChild(node);
            requestAnimationFrame(() => node.classList.add('is-visible'));
            window.setTimeout(() => { node.classList.remove('is-visible'); window.setTimeout(() => node.remove(), 220); }, 2800);
        };

        const filterCards = document.querySelectorAll('.admission-list-card');
        filterCards.forEach((card) => {
            const search = card.querySelector('[data-admission-search]');
            const filters = [...card.querySelectorAll('[data-admission-filter]')];
            const rows = [...card.querySelectorAll('[data-admission-row]')];
            const empty = card.querySelector('[data-admission-empty]');
            const count = card.querySelector('[data-visible-count]');
            const applyFilters = () => {
                const query = (search?.value || '').trim().toLowerCase();
                let visible = 0;
                rows.forEach((row) => {
                    const matchesSearch = !query || row.dataset.search.includes(query);
                    const matchesFilters = filters.every((filter) => !filter.value || row.dataset[filter.dataset.admissionFilter] === filter.value.toLowerCase());
                    const show = matchesSearch && matchesFilters;
                    row.hidden = !show;
                    if (show) visible += 1;
                });
                if (count) count.textContent = visible;
                if (empty) empty.hidden = visible !== 0;
            };
            search?.addEventListener('input', applyFilters);
            filters.forEach((filter) => filter.addEventListener('change', applyFilters));
        });

        document.querySelectorAll('[data-export-admission]').forEach((button) => button.addEventListener('click', () => {
            const table = document.querySelector('[data-admission-table]');
            if (!table) return;
            const rows = [...table.querySelectorAll('tr:not([hidden])')].map((row) => [...row.querySelectorAll('th, td')].slice(0, -1).map((cell) => `"${cell.innerText.replaceAll('"', '""').replaceAll('\n', ' ')}"`).join(','));
            const blob = new Blob([rows.join('\n')], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'admission-export.csv';
            link.click();
            URL.revokeObjectURL(link.href);
            toast('Admission data exported', 'success');
        }));

        const wizard = document.querySelector('[data-admission-wizard]');
        if (wizard) {
            const steps = [...wizard.querySelectorAll('[data-admission-step]')];
            const panels = [...wizard.querySelectorAll('[data-admission-step-panel]')];
            const status = wizard.querySelector('[data-step-status]');
            const draftStatus = wizard.querySelector('[data-draft-status]');
            const back = wizard.querySelector('[data-step-back]');
            const next = wizard.querySelector('[data-step-next]');
            let current = 0;

            const refreshReview = () => wizard.querySelectorAll('[data-review-value]').forEach((node) => {
                const values = node.dataset.reviewValue.split(',').map((name) => wizard.querySelector(`[name="${name}"]`)?.value || '').filter(Boolean);
                node.textContent = values.length ? values.join(' ') : 'Not provided';
            });

            const update = () => {
                steps.forEach((step, index) => {
                    step.classList.toggle('is-current', index === current);
                    step.classList.toggle('is-complete', index < current);
                    step.setAttribute('aria-selected', index === current ? 'true' : 'false');
                });
                panels.forEach((panel, index) => {
                    panel.classList.toggle('is-active', index === current);
                    panel.setAttribute('aria-hidden', index === current ? 'false' : 'true');
                });
                const label = steps[current]?.querySelector('strong')?.textContent || '';
                if (status) status.textContent = `Step ${current + 1} of ${steps.length} · ${label} information`;
                if (back) back.disabled = current === 0;
                if (next) next.textContent = current === steps.length - 1 ? 'Submit application' : 'Save & continue';
                refreshReview();
            };

            const isValid = () => {
                const required = [...panels[current].querySelectorAll('[required]')];
                const invalid = required.find((field) => !field.checkValidity());
                if (invalid) { invalid.reportValidity(); return false; }
                return true;
            };

            steps.forEach((step, index) => step.addEventListener('click', () => { if (index <= current) { current = index; update(); } }));
            wizard.querySelectorAll('[data-admission-value]').forEach((field) => field.addEventListener('input', refreshReview));
            wizard.querySelectorAll('[data-admission-file]').forEach((input) => input.addEventListener('change', () => {
                const drop = input.closest('[data-file-drop]');
                const label = drop?.querySelector('[data-file-name]');
                if (input.files[0]) { drop.classList.add('has-file'); label.textContent = input.files[0].name; }
                const files = wizard.querySelectorAll('[data-admission-file]').length - [...wizard.querySelectorAll('[data-admission-file]')].filter((item) => !item.files.length).length;
                const reviewFiles = wizard.querySelector('[data-review-files]');
                if (reviewFiles) reviewFiles.textContent = `${files} file${files === 1 ? '' : 's'} attached`;
            }));
            back?.addEventListener('click', () => { if (current > 0) { current -= 1; update(); } });
            next?.addEventListener('click', () => {
                if (!isValid()) return;
                if (current < panels.length - 1) { current += 1; update(); }
                else { draftStatus.textContent = 'Application submitted'; toast('Application submitted for review', 'success'); }
            });
            wizard.querySelector('[data-save-draft]')?.addEventListener('click', () => { draftStatus.textContent = 'Draft saved just now'; toast('Application draft saved', 'success'); });
            update();
        }

        document.querySelectorAll('[data-admission-tab]').forEach((button) => button.addEventListener('click', () => {
            const key = button.dataset.admissionTab;
            document.querySelectorAll('[data-admission-tab]').forEach((item) => item.classList.toggle('is-active', item === button));
            document.querySelectorAll('[data-admission-tab-panel]').forEach((panel) => panel.classList.toggle('is-active', panel.dataset.admissionTabPanel === key));
        }));

        document.querySelector('[data-print-receipt]')?.addEventListener('click', () => window.print());
        document.querySelector('[data-save-enquiry]')?.addEventListener('click', () => toast('Enquiry saved to the admissions queue', 'success'));
        document.querySelector('[data-approve-admission]')?.addEventListener('click', () => toast('Application approved and family notified', 'success'));
        document.querySelector('[data-reject-admission]')?.addEventListener('click', () => toast('Application marked for follow-up', 'information'));
    })();
</script>
