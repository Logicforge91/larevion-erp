<script>
    (() => {
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'portal-toast';
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2400);
        };
        const writeStorage = (key, value) => {
            try {
                localStorage.setItem(key, value);
            } catch {
                // Storage is optional for theme preference.
            }
        };
        document.querySelectorAll('[data-portal-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.portalToast)));
        const sidebar = document.querySelector('#portalSidebar');
        const overlay = document.querySelector('#portalOverlay');
        const open = document.querySelector('#portalOpen');
        const close = document.querySelector('#portalClose');
        const setOpen = (value) => { sidebar?.classList.toggle('is-open', value); overlay?.classList.toggle('is-visible', value); open?.setAttribute('aria-expanded', String(value)); };
        open?.addEventListener('click', () => setOpen(true));
        close?.addEventListener('click', () => setOpen(false));
        overlay?.addEventListener('click', () => setOpen(false));
        document.querySelector('#portalTheme')?.addEventListener('click', () => { const dark = document.documentElement.dataset.theme !== 'dark'; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; writeStorage('larevion-theme', dark ? 'dark' : 'light'); });
        const closeMenus = () => document.querySelectorAll('[data-header-menu].is-open').forEach((menu) => { menu.parentElement?.classList.remove('is-open'); menu.parentElement?.querySelector('[data-header-menu-toggle]')?.setAttribute('aria-expanded', 'false'); });
        document.querySelectorAll('[data-header-menu-toggle]').forEach((button) => button.addEventListener('click', (event) => { event.stopPropagation(); const menu = document.querySelector(`#${button.getAttribute('aria-controls')}`)?.parentElement; const isOpen = menu?.classList.contains('is-open'); closeMenus(); menu?.classList.toggle('is-open', !isOpen); button.setAttribute('aria-expanded', String(!isOpen)); }));
        document.querySelectorAll('[data-language]').forEach((button) => button.addEventListener('click', () => { const url = new URL(window.location.href); url.searchParams.set('lang', button.dataset.language); window.location.assign(url.toString()); }));
        document.addEventListener('click', (event) => { if (!event.target.closest('.header-menu')) closeMenus(); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape') { setOpen(false); closeMenus(); } });
    })();
</script>
