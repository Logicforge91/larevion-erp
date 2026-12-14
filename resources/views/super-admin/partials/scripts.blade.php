<script>
    (() => {
        const listing = document.querySelector('[data-super-admin-list]');
        if (!listing) return;

        const search = listing.querySelector('[data-module-search]');
        const status = listing.querySelector('[data-module-status]');

        const rows = [...listing.querySelectorAll('[data-module-row]')];
        const count = listing.querySelector('[data-module-count]');
        const matches = (row) => {
            const query = search?.value.trim().toLowerCase() || '';
            const text = row.textContent.toLowerCase();
            return (!query || text.includes(query)) && (!status?.value || row.dataset.status === status.value);
        };
        const render = () => {
            const visible = rows.filter(matches);
            rows.forEach((row) => { row.hidden = !visible.includes(row); });
            if (count) count.textContent = `${visible.length} ${visible.length === 1 ? 'record' : 'records'}`;
        };
        search?.addEventListener('input', render);
        status?.addEventListener('change', render);
        listing.querySelector('[data-module-export]')?.addEventListener('click', () => {
            const visible = rows.filter(matches);
            const headers = [...listing.querySelectorAll('thead th')].slice(0, -1).map((cell) => `"${cell.textContent.trim().replaceAll('"', '""')}"`).join(',');
            const csv = [headers, ...visible.map((row) => [...row.querySelectorAll('td')].slice(0, -1).map((cell) => `"${cell.textContent.trim().replaceAll('"', '""')}"`).join(','))].filter(Boolean).join('\n');
            const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
            const link = document.createElement('a');
            link.href = url;
            link.download = `${document.title.split(' — ')[0].toLowerCase().replaceAll(/[^a-z0-9]+/g, '-')}-export.csv`;
            link.click();
            URL.revokeObjectURL(url);
        });
        document.querySelector('a[href="#module-export"]')?.addEventListener('click', (event) => {
            event.preventDefault();
            listing.querySelector('[data-module-export]')?.click();
        });
        if (search || status) render();
    })();
</script>
<script>
    (() => {
        const globalSearch = document.querySelector('[data-admin-global-search]');
        const globalSearchForm = document.querySelector('[data-admin-global-search-form]');
        if (!globalSearch || !globalSearchForm) return;

        globalSearchForm.addEventListener('click', () => {
            if (window.matchMedia('(max-width: 720px)').matches) {
                globalSearchForm.classList.add('is-expanded');
                globalSearch.focus();
            }
        });

        document.addEventListener('click', (event) => {
            if (!globalSearchForm.contains(event.target) && !globalSearch.value) {
                globalSearchForm.classList.remove('is-expanded');
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== '/' || ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) return;

            event.preventDefault();
            globalSearch.focus();
        });
    })();
</script>
