<script>
    (() => {
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'portal-toast';
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2400);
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
        document.querySelector('#portalTheme')?.addEventListener('click', () => { const dark = document.documentElement.dataset.theme !== 'dark'; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; localStorage.setItem('larevion-theme', dark ? 'dark' : 'light'); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape') setOpen(false); });
    })();
</script>
