import '../css/edunexa.css';

/* EduNexa shell behaviour: sidebar, menus, search shortcut, KPI counters. */

const root = document.documentElement;

const restoreSidebar = () => {
    try {
        if (localStorage.getItem('edunexa-sidebar') === 'collapsed' && window.innerWidth > 1024) {
            document.body.classList.add('ex-sidebar-collapsed');
        }
    } catch {
        /* Storage unavailable — sidebar still works expanded. */
    }
};

restoreSidebar();

document.querySelectorAll('[data-mobile-record-search]').forEach(input => {
    input.addEventListener('input', () => {
        const query = input.value.trim().toLowerCase();
        input.closest('.figma-mobile-content')?.querySelectorAll('[data-mobile-record]').forEach(record => {
            record.hidden = !record.dataset.search.includes(query);
        });
    });
});

document.querySelectorAll('[data-mobile-school-admin-open]').forEach(button => {
    button.addEventListener('click', () => document.querySelector('[data-ex-mobile-toggle]')?.click());
});

const collapseButton = document.querySelector('[data-ex-collapse]');
const syncCollapseButton = () => {
    const collapsed = document.body.classList.contains('ex-sidebar-collapsed');
    collapseButton?.setAttribute('aria-expanded', String(!collapsed));
    collapseButton?.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
    collapseButton?.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
};
syncCollapseButton();
collapseButton?.addEventListener('click', () => {
    const collapsed = document.body.classList.toggle('ex-sidebar-collapsed');
    syncCollapseButton();
    try { localStorage.setItem('edunexa-sidebar', collapsed ? 'collapsed' : 'expanded'); } catch { /* noop */ }
});

const closeMobile = () => {
    document.body.classList.remove('ex-mobile-open');
    document.querySelector('[data-ex-mobile-toggle]')?.setAttribute('aria-expanded', 'false');
};

document.querySelector('[data-ex-mobile-toggle]')?.addEventListener('click', (event) => {
    if (window.innerWidth <= 1024) {
        document.body.classList.remove('ex-sidebar-collapsed');
        syncCollapseButton();
    }
    const open = document.body.classList.toggle('ex-mobile-open');
    event.currentTarget.setAttribute('aria-expanded', String(open));
});

document.querySelector('[data-ex-scrim]')?.addEventListener('click', closeMobile);
document.querySelector('[data-ex-sidebar-close]')?.addEventListener('click', closeMobile);

const menus = [...document.querySelectorAll('[data-ex-menu]')];

const closeMenus = (except = null) => {
    menus.forEach((menu) => {
        if (menu !== except) {
            menu.querySelector('[data-ex-menu-panel]')?.setAttribute('hidden', '');
            menu.querySelector('[data-ex-menu-toggle]')?.setAttribute('aria-expanded', 'false');
        }
    });
};

menus.forEach((menu) => {
    const toggle = menu.querySelector('[data-ex-menu-toggle]');
    const panel = menu.querySelector('[data-ex-menu-panel]');
    if (!toggle || !panel) return;
    toggle.addEventListener('click', (event) => {
        event.stopPropagation();
        const willOpen = panel.hasAttribute('hidden');
        closeMenus(menu);
        panel.toggleAttribute('hidden', !willOpen);
        toggle.setAttribute('aria-expanded', String(willOpen));
    });
    panel.addEventListener('click', (event) => event.stopPropagation());
});

document.addEventListener('click', () => closeMenus());
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeMenus();
        closeMobile();
    }
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        const search = document.querySelector('[data-ex-search]');
        if (search) {
            event.preventDefault();
            search.focus();
        }
    }
});

/* Animated KPI counters (respect reduced-motion via CSS media query elsewhere). */
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

document.querySelectorAll('[data-ex-count]').forEach((node) => {
    const target = Number(node.dataset.exCount);
    if (!Number.isFinite(target) || reducedMotion) return;
    const suffix = node.dataset.exSuffix || '';
    const prefix = node.dataset.exPrefix || '';
    const decimals = Number(node.dataset.exDecimals || 0);
    const duration = 750;
    const start = performance.now();
    const tick = (now) => {
        const progress = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - progress, 3);
        const value = target * eased;
        node.textContent = prefix + value.toLocaleString(undefined, {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        }) + suffix;
        if (progress < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
});

/* Chart bars animate from 0 to their inline height on load. */
if (!reducedMotion) {
    document.querySelectorAll('.ex-chart__bar').forEach((bar) => {
        const height = bar.style.height;
        bar.style.height = '0%';
        requestAnimationFrame(() => requestAnimationFrame(() => { bar.style.height = height; }));
    });
    document.querySelectorAll('.ex-progress > span').forEach((bar) => {
        const width = bar.style.width;
        bar.style.width = '0%';
        requestAnimationFrame(() => requestAnimationFrame(() => { bar.style.width = width; }));
    });
}

/* Auth module: password visibility toggle + submit loading state. */
document.querySelectorAll('[data-en-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = button.closest('.en-input-wrap')?.querySelector('input');
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        input.focus();
    });
});

document.querySelectorAll('form[data-en-form]').forEach((form) => {
    form.addEventListener('submit', () => {
        form.querySelectorAll('button[type="submit"]').forEach((button) => {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            const label = button.querySelector('[data-en-submit-label]');
            if (label) label.textContent = 'Please wait…';
        });
    });
});

/* Workspace-grid selector on the auth page mirrors the hidden <select>. */
const workspaceGrid = document.querySelector('[data-en-workspace-grid]');
const workspaceSelect = document.querySelector('[data-en-workspace-select]');

if (workspaceGrid && workspaceSelect) {
    workspaceGrid.querySelectorAll('button[data-en-workspace]').forEach((button) => {
        button.addEventListener('click', () => {
            const value = button.dataset.enWorkspace;
            workspaceSelect.value = value;
            workspaceSelect.dispatchEvent(new Event('change', { bubbles: true }));
            workspaceGrid.querySelectorAll('button').forEach((item) => {
                item.classList.toggle('is-selected', item === button);
                item.setAttribute('aria-pressed', String(item === button));
            });
        });
    });
}

/* Keep the workspace <select> (accessible fallback) in sync. */
workspaceSelect?.addEventListener('change', () => {
    workspaceGrid?.querySelectorAll('button[data-en-workspace]').forEach((item) => {
        const active = item.dataset.enWorkspace === workspaceSelect.value;
        item.classList.toggle('is-selected', active);
        item.setAttribute('aria-pressed', String(active));
    });
});

root.dataset.edunexaReady = 'true';

/* Topbar search filters the sidebar module links live (⌘K to focus). */
const searchInput = document.querySelector('[data-ex-search]');
if (searchInput) {
    searchInput.addEventListener('input', () => {
        const query = searchInput.value.trim().toLowerCase();
        document.querySelectorAll('[data-ex-nav-link]').forEach((link) => {
            link.hidden = query !== '' && !link.textContent.toLowerCase().includes(query);
        });
    });
}

/* Tenant/school switchers in the shell top bar submit on change. */
document.querySelectorAll('[data-ex-auto-submit]').forEach((select) => {
    select.addEventListener('change', () => select.form?.requestSubmit());
});
