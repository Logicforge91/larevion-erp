<script>
    document.querySelectorAll('[data-mobile-record-search]').forEach((input) => input.addEventListener('input', () => {
        const query = input.value.trim().toLowerCase();
        input.closest('.figma-mobile-content')?.querySelectorAll('[data-mobile-record]').forEach((record) => {
            record.hidden = Boolean(query) && !record.dataset.search.includes(query);
        });
    }));
    (() => {
        const body = document.body;
        const sidebar = document.querySelector('#schoolAdminSidebar');
        const overlay = document.querySelector('#schoolAdminOverlay');
        const collapseButton = document.querySelector('#schoolAdminCollapse');
        const openButton = document.querySelector('#schoolAdminOpen');
        const closeButton = document.querySelector('#schoolAdminClose');
        const setSidebarOpen = (open) => {
            sidebar?.classList.toggle('is-open', open);
            overlay?.classList.toggle('is-visible', open);
            openButton?.setAttribute('aria-expanded', String(open));
            document.querySelectorAll('[data-mobile-school-admin-open]').forEach((button) => button.setAttribute('aria-expanded', String(open)));
        };

        openButton?.addEventListener('click', () => setSidebarOpen(true));
        document.querySelectorAll('[data-mobile-school-admin-open]').forEach((button) => button.addEventListener('click', () => setSidebarOpen(true)));
        closeButton?.addEventListener('click', () => setSidebarOpen(false));
        overlay?.addEventListener('click', () => setSidebarOpen(false));

        document.querySelector('[data-workspace-switcher]')?.addEventListener('click', () => {
            document.querySelector('.header-switcher--school')?.click();
        });

        const setCollapsed = (collapsed) => {
            body?.classList.toggle('sidebar-collapsed', collapsed);
            collapseButton?.setAttribute('aria-expanded', String(!collapsed));

            try {
                localStorage.setItem('school-admin-sidebar', collapsed ? 'collapsed' : 'expanded');
            } catch {
                // Storage can be unavailable in private browsing or restrictive environments.
            }
        };

        let savedSidebarState = null;
        try {
            savedSidebarState = localStorage.getItem('school-admin-sidebar');
        } catch {
            savedSidebarState = null;
        }
        setCollapsed(savedSidebarState === 'collapsed');
        collapseButton?.addEventListener('click', () => setCollapsed(!body?.classList.contains('sidebar-collapsed')));

        document.querySelectorAll('[data-submenu-toggle]').forEach((button) => button.addEventListener('click', () => {
            const item = button.closest('[data-nav-item]');
            const submenu = document.querySelector(`#${button.getAttribute('aria-controls')}`);
            if (!item || !submenu) {
                return;
            }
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


        const closeHeaderMenus = () => document.querySelectorAll('.header-menu.is-open').forEach((menu) => {
            menu.classList.remove('is-open');
            menu.querySelector('[data-header-menu-toggle]')?.setAttribute('aria-expanded', 'false');
        });

        document.querySelectorAll('[data-header-menu-toggle]').forEach((button) => button.addEventListener('click', (event) => {
            event.stopPropagation();
            const menu = button.closest('.header-menu');
            if (!menu) {
                return;
            }
            const open = menu.classList.toggle('is-open');
            document.querySelectorAll('.header-menu.is-open').forEach((other) => {
                if (other !== menu) {
                    other.classList.remove('is-open');
                    other.querySelector('[data-header-menu-toggle]')?.setAttribute('aria-expanded', 'false');
                }
            });
            button.setAttribute('aria-expanded', String(open));
        }));
        document.addEventListener('click', (event) => { if (!event.target.closest('.header-menu')) closeHeaderMenus(); });
        document.querySelectorAll('[data-language]').forEach((button) => button.addEventListener('click', () => {
            const url = new URL(window.location.href);
            url.searchParams.set('lang', button.dataset.language);
            window.location.assign(url.toString());
        }));

        document.addEventListener('keydown', (event) => {
            if (event.key === '/') {
                const target = document.activeElement;
                if (!['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) {
                    event.preventDefault();
                    document.querySelector('.search-box input')?.focus();
                }
            }
            if (event.key === 'Escape') { setSidebarOpen(false); closeHeaderMenus(); }
        });
    })();
</script>
