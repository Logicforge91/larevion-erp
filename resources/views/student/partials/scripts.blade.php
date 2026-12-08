<script>
    (() => {
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'student-toast is-visible';
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2600);
        };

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
        search?.addEventListener('input', applyFilters);
        filters.forEach((filter) => filter.addEventListener('change', applyFilters));
        document.querySelector('[data-student-reset]')?.addEventListener('click', () => {
            if (search) search.value = '';
            filters.forEach((filter) => { filter.value = ''; });
            applyFilters();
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
        document.querySelector('[data-save-student]')?.addEventListener('click', () => toast('Student profile saved'));
        document.querySelector('[data-edit-student]')?.addEventListener('click', () => toast('Student editing mode enabled'));
    })();
</script>
