import { debounce } from './api-client.js';

(() => {
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

        const search = document.querySelector('[data-student-search]');
        const filters = [...document.querySelectorAll('[data-student-filter]')];
        const rows = [...document.querySelectorAll('[data-student-row]')];
        const visibleCount = document.querySelector('[data-student-visible-count]');
        const footerCount = document.querySelector('[data-student-footer-count]');
        const empty = document.querySelector('[data-student-empty]');
        const applyFilters = () => {
            if (!rows.length) return;
            const query = (search?.value || '').trim().toLowerCase();
            let visible = 0;
            rows.forEach((row) => {
                const matchesSearch = !query || row.dataset.search.includes(query);
                const matchesFilters = filters.every((filter) => !filter.value || row.dataset[filter.dataset.studentFilter] === filter.value.toLowerCase());
                const show = matchesSearch && matchesFilters;
                row.hidden = !show;
                if (show) visible += 1;
            });
            if (visibleCount) visibleCount.textContent = visible;
            if (footerCount) footerCount.textContent = visible;
            if (empty) empty.hidden = visible !== 0;
        };
        search?.addEventListener('input', debounce(applyFilters, 180));
        filters.forEach((filter) => filter.addEventListener('change', applyFilters));
        document.querySelector('[data-student-apply]')?.addEventListener('click', applyFilters);
        document.querySelector('[data-student-reset]')?.addEventListener('click', () => {
            if (search) search.value = '';
            filters.forEach((filter) => { filter.value = ''; });
            applyFilters();
        });
        document.querySelector('[data-student-export]')?.addEventListener('click', () => {
            const visibleRows = rows.filter((row) => !row.hidden);
            const isGuardianList = document.querySelector('h1')?.textContent?.trim() === 'Guardians';
            const csvRows = [[isGuardianList ? 'Guardian' : 'Student', isGuardianList ? 'Contact' : 'Admission number', 'Class', 'Status'], ...visibleRows.map((row) => {
                const cells = row.querySelectorAll('td');
                const student = cells[0]?.querySelector('strong')?.textContent?.trim() || '';
                const admissionNumber = cells[0]?.querySelector('small')?.textContent?.trim() || '';
                const className = cells[1]?.textContent?.trim() || '';
                const status = cells[3]?.textContent?.trim() || '';

                return [student, admissionNumber, className, status];
            })];
            const escapeCsv = (value) => `"${String(value).replaceAll('"', '""')}"`;
            const blob = new Blob([csvRows.map((row) => row.map(escapeCsv).join(',')).join('\n')], { type: 'text/csv;charset=utf-8' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = isGuardianList ? 'guardians.csv' : 'students.csv';
            link.click();
            URL.revokeObjectURL(link.href);
            toast(`${visibleRows.length} ${isGuardianList ? 'guardians' : 'students'} exported`, 'success');
        });

        const activateTab = (key) => {
            document.querySelectorAll('[data-student-tab]').forEach((tab) => {
                const active = tab.dataset.studentTab === key;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            document.querySelectorAll('[data-student-panel]').forEach((panel) => panel.classList.toggle('is-active', panel.dataset.studentPanel === key));
        };
        document.querySelectorAll('[data-student-tab]').forEach((tab) => tab.addEventListener('click', () => activateTab(tab.dataset.studentTab)));
        document.querySelectorAll('[data-student-tab-link]').forEach((link) => link.addEventListener('click', () => activateTab(link.dataset.studentTabLink)));
        document.querySelector('[data-print-student]')?.addEventListener('click', () => window.print());
        document.querySelector('[data-edit-student]')?.addEventListener('click', () => toast('Student editing mode enabled'));
    })();
