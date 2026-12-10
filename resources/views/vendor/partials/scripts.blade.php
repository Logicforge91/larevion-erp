<script>
    (() => {
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'vendor-toast';
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2600);
        };
        const readStorage = (key) => {
            try {
                return localStorage.getItem(key);
            } catch {
                return null;
            }
        };
        const writeStorage = (key, value) => {
            try {
                localStorage.setItem(key, value);
            } catch {
                // Storage is optional for navigation preferences.
            }
        };
        document.querySelectorAll('[data-vendor-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.vendorToast)));
        document.querySelector('[data-vendor-form]')?.addEventListener('submit', (event) => { event.preventDefault(); toast('Changes saved to the vendor activity history'); });

        const body = document.body;
        const sidebar = document.querySelector('#vendorSidebar');
        const overlay = document.querySelector('#vendorOverlay');
        const collapse = document.querySelector('#vendorCollapse');
        const open = document.querySelector('#vendorOpen');
        const close = document.querySelector('#vendorClose');
        const setOpen = (value) => { sidebar?.classList.toggle('is-open', value); overlay?.classList.toggle('is-visible', value); open?.setAttribute('aria-expanded', String(value)); };
        open?.addEventListener('click', () => setOpen(true)); close?.addEventListener('click', () => setOpen(false)); overlay?.addEventListener('click', () => setOpen(false));
        const setCollapsed = (value) => { body.classList.toggle('sidebar-collapsed', value); collapse?.setAttribute('aria-expanded', String(!value)); writeStorage('vendor-sidebar', value ? 'collapsed' : 'expanded'); };
        setCollapsed(readStorage('vendor-sidebar') === 'collapsed'); collapse?.addEventListener('click', () => setCollapsed(!body.classList.contains('sidebar-collapsed')));
        document.querySelectorAll('[data-vendor-submenu-toggle]').forEach((button) => button.addEventListener('click', () => { const submenu = document.querySelector(`#${button.getAttribute('aria-controls')}`); const expanded = button.getAttribute('aria-expanded') === 'true'; button.setAttribute('aria-expanded', String(!expanded)); submenu?.classList.toggle('is-open', !expanded); }));
        document.querySelector('#vendorTheme')?.addEventListener('click', () => { const dark = document.documentElement.dataset.theme !== 'dark'; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; writeStorage('larevion-theme', dark ? 'dark' : 'light'); });
        const closeHeaderMenus = () => document.querySelectorAll('.header-menu.is-open').forEach((menu) => { menu.classList.remove('is-open'); menu.querySelector('[data-header-menu-toggle]')?.setAttribute('aria-expanded', 'false'); });
        document.querySelectorAll('[data-header-menu-toggle]').forEach((button) => button.addEventListener('click', (event) => { event.stopPropagation(); const menu = button.closest('.header-menu'); const open = menu.classList.toggle('is-open'); document.querySelectorAll('.header-menu.is-open').forEach((other) => { if (other !== menu) { other.classList.remove('is-open'); other.querySelector('[data-header-menu-toggle]')?.setAttribute('aria-expanded', 'false'); } }); button.setAttribute('aria-expanded', String(open)); }));
        document.querySelectorAll('[data-language]').forEach((button) => button.addEventListener('click', () => { const url = new URL(window.location.href); url.searchParams.set('lang', button.dataset.language); window.location.assign(url.toString()); }));
        document.addEventListener('click', (event) => { if (!event.target.closest('.header-menu')) closeHeaderMenus(); });

        const rows = [...document.querySelectorAll('[data-vendor-row]')]; const search = document.querySelector('[data-vendor-search]'); const status = document.querySelector('[data-vendor-status]'); const count = document.querySelector('[data-vendor-count]'); const footer = document.querySelector('[data-vendor-footer-count]'); const empty = document.querySelector('[data-vendor-empty]');
        const filterRows = () => { const query = search?.value.toLowerCase().trim() || ''; const selected = status?.value.toLowerCase().trim() || ''; let visible = 0; rows.forEach((row) => { const show = (!query || row.dataset.search.includes(query)) && (!selected || row.dataset.status.includes(selected)); row.hidden = !show; if (show) visible += 1; }); if (count) count.textContent = visible; if (footer) footer.textContent = visible; if (empty) empty.hidden = visible !== 0; };
        search?.addEventListener('input', filterRows); status?.addEventListener('change', filterRows); document.querySelector('[data-vendor-reset]')?.addEventListener('click', () => { if (search) search.value = ''; if (status) status.value = ''; filterRows(); toast('Filters reset'); });
        document.querySelectorAll('[data-vendor-workflow]').forEach((button) => button.addEventListener('click', () => { const steps = [...document.querySelectorAll('[data-vendor-stepper] .vendor-step')]; const current = steps.findIndex((step) => step.classList.contains('is-current')); if (current >= 0 && current < steps.length - 1) { steps[current].classList.remove('is-current'); steps[current].classList.add('is-complete'); steps[current + 1].classList.add('is-current'); toast(`${steps[current + 1].querySelector('strong').textContent} step opened`); } else { toast('Workflow completed.'); } }));
        document.addEventListener('keydown', (event) => { if (event.key === '/') { const target = document.activeElement; if (!['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) { event.preventDefault(); document.querySelector('.vendor-search input, .search-box input')?.focus(); } } if (event.key === 'Escape') { setOpen(false); closeHeaderMenus(); } });
    })();
</script>
