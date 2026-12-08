<script>
    (() => {
        const body = document.body;
        const sidebar = document.querySelector('#schoolAdminSidebar');
        const overlay = document.querySelector('#schoolAdminOverlay');
        const collapseButton = document.querySelector('#schoolAdminCollapse');
        const openButton = document.querySelector('#schoolAdminOpen');
        const closeButton = document.querySelector('#schoolAdminClose');
        const setSidebarOpen = (open) => { sidebar.classList.toggle('is-open', open); overlay.classList.toggle('is-visible', open); openButton.setAttribute('aria-expanded', String(open)); };

        openButton.addEventListener('click', () => setSidebarOpen(true));
        closeButton.addEventListener('click', () => setSidebarOpen(false));
        overlay.addEventListener('click', () => setSidebarOpen(false));

        const setCollapsed = (collapsed) => { body.classList.toggle('sidebar-collapsed', collapsed); collapseButton.setAttribute('aria-expanded', String(!collapsed)); localStorage.setItem('school-admin-sidebar', collapsed ? 'collapsed' : 'expanded'); };
        setCollapsed(localStorage.getItem('school-admin-sidebar') === 'collapsed');
        collapseButton.addEventListener('click', () => setCollapsed(!body.classList.contains('sidebar-collapsed')));

        document.querySelectorAll('[data-submenu-toggle]').forEach((button) => button.addEventListener('click', () => {
            const item = button.closest('[data-nav-item]');
            const submenu = document.querySelector(`#${button.getAttribute('aria-controls')}`);
            const expanded = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', String(!expanded));
            submenu.classList.toggle('is-open', !expanded);
            item.classList.toggle('is-expanded', !expanded);
        }));

        document.querySelectorAll('[data-nav-link]').forEach((link) => link.addEventListener('click', () => {
            document.querySelectorAll('[data-nav-link]').forEach((item) => item.classList.remove('active'));
            link.classList.add('active');
            setSidebarOpen(false);
        }));

        document.querySelector('#schoolAdminTheme').addEventListener('click', () => {
            const dark = document.documentElement.dataset.theme !== 'dark';
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            localStorage.setItem('larevion-theme', dark ? 'dark' : 'light');
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === '/') {
                const target = document.activeElement;
                if (!['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) {
                    event.preventDefault();
                    document.querySelector('.search-box input').focus();
                }
            }
            if (event.key === 'Escape') setSidebarOpen(false);
        });
    })();
</script>
