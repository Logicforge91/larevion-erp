<script>
    (() => {
        const toast = (message, type = 'info') => window.LarevionUI?.toast(message, type);

        const closeHeaderMenus = () => document.querySelectorAll('.header-menu.is-open').forEach((menu) => { menu.classList.remove('is-open'); menu.querySelector('[data-header-menu-toggle]')?.setAttribute('aria-expanded', 'false'); });
        document.querySelectorAll('[data-header-menu-toggle]').forEach((button) => button.addEventListener('click', (event) => { event.stopPropagation(); const menu = button.closest('.header-menu'); const open = menu.classList.toggle('is-open'); document.querySelectorAll('.header-menu.is-open').forEach((other) => { if (other !== menu) { other.classList.remove('is-open'); other.querySelector('[data-header-menu-toggle]')?.setAttribute('aria-expanded', 'false'); } }); button.setAttribute('aria-expanded', String(open)); }));
        document.querySelectorAll('[data-language]').forEach((button) => button.addEventListener('click', () => { const url = new URL(window.location.href); url.searchParams.set('lang', button.dataset.language); window.location.assign(url.toString()); }));
        document.addEventListener('click', (event) => { if (!event.target.closest('.header-menu')) closeHeaderMenus(); });

        const rows = [...document.querySelectorAll('[data-vendor-row]')]; const search = document.querySelector('[data-vendor-search]'); const status = document.querySelector('[data-vendor-status]'); const count = document.querySelector('[data-vendor-count]'); const footer = document.querySelector('[data-vendor-footer-count]'); const empty = document.querySelector('[data-vendor-empty]');
        const filterRows = () => { const query = search?.value.toLowerCase().trim() || ''; const selected = status?.value.toLowerCase().trim() || ''; let visible = 0; rows.forEach((row) => { const show = (!query || row.dataset.search.includes(query)) && (!selected || row.dataset.status.includes(selected)); row.hidden = !show; if (show) visible += 1; }); if (count) count.textContent = visible; if (footer) footer.textContent = visible; if (empty) empty.hidden = visible !== 0; };
        search?.addEventListener('input', filterRows); status?.addEventListener('change', filterRows); document.querySelector('[data-vendor-reset]')?.addEventListener('click', () => { if (search) search.value = ''; if (status) status.value = ''; filterRows(); toast('Filters reset'); });
        document.addEventListener('keydown', (event) => { if (event.key === '/') { const target = document.activeElement; if (!['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) { event.preventDefault(); document.querySelector('.vendor-search input, .search-box input')?.focus(); } } if (event.key === 'Escape') { closeHeaderMenus(); } });
    })();
</script>
