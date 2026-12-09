<script>
    (() => {
        const body = document.body;
        const sidebar = document.querySelector('#superAdminSidebar');
        const overlay = document.querySelector('#superAdminOverlay');
        const collapseButton = document.querySelector('#superAdminCollapse');
        const openButton = document.querySelector('#superAdminOpen');
        const closeButton = document.querySelector('#superAdminClose');
        const setSidebarOpen = (open) => {
            sidebar?.classList.toggle('is-open', open);
            overlay?.classList.toggle('is-visible', open);
            openButton?.setAttribute('aria-expanded', String(open));
        };

        openButton?.addEventListener('click', () => setSidebarOpen(true));
        closeButton?.addEventListener('click', () => setSidebarOpen(false));
        overlay?.addEventListener('click', () => setSidebarOpen(false));

        const setCollapsed = (collapsed) => {
            body.classList.toggle('sidebar-collapsed', collapsed);
            collapseButton?.setAttribute('aria-expanded', String(!collapsed));
            localStorage.setItem('super-admin-sidebar', collapsed ? 'collapsed' : 'expanded');
        };

        if (collapseButton) {
            setCollapsed(localStorage.getItem('super-admin-sidebar') === 'collapsed');
            collapseButton.addEventListener('click', () => setCollapsed(!body.classList.contains('sidebar-collapsed')));
        }

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') setSidebarOpen(false);
        });
    })();
</script>
