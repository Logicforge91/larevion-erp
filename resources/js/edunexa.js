import '../css/edunexa.css';
import { initGlobalSearch } from './edunexa/global-search.js';

const startGlobalSearch = () => initGlobalSearch();
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', startGlobalSearch, { once: true });
} else {
    startGlobalSearch();
}

/* EduNexa shell behaviour: sidebar, menus, search shortcut, KPI counters. */

const root = document.documentElement;

const debounce = (fn, delay) => {
    let timer;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
};

const initBackgroundTasks = () => {
    const root = document.querySelector('[data-background-tasks]');
    const list = root?.querySelector('[data-background-task-list]');
    const badge = root?.querySelector('[data-background-task-count]');
    const summary = root?.querySelector('[data-background-task-summary]');
    if (!root || !list || !badge || !summary) return;

    let hasLoaded = false;
    let requestInFlight = false;

    const headers = () => {
        const token = document.querySelector('meta[name="api-token"]')?.content;
        return token ? { Accept: 'application/json', Authorization: `Bearer ${token}` } : { Accept: 'application/json' };
    };
    const label = (type) => String(type || 'Background operation').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
    const renderState = (type, title, message, onRetry = null) => {
        list.replaceChildren();
        const state = document.createElement('div');
        state.className = type === 'error'
            ? 'ui-state ui-state--error ui-error-state'
            : type === 'loading'
                ? 'ui-state ui-state--loading ui-loading-state'
                : 'ui-state ui-state--empty ui-empty-state';
        state.dataset.uiState = type;
        state.setAttribute('role', type === 'error' ? 'alert' : 'status');
        state.setAttribute('aria-live', type === 'error' ? 'assertive' : 'polite');

        if (type === 'loading') {
            state.setAttribute('aria-busy', 'true');
            state.setAttribute('aria-label', title);
            const srOnly = document.createElement('span');
            srOnly.className = 'sr-only';
            srOnly.textContent = `${title}…`;
            const copy = document.createElement('p');
            copy.className = 'ui-loading-state__message';
            copy.textContent = message;
            state.append(srOnly, copy);
            [88, 68].forEach((width, index) => {
                const skeleton = document.createElement('span');
                skeleton.className = 'ui-skeleton';
                skeleton.style.height = index === 0 ? '18px' : '14px';
                skeleton.style.width = `${width}%`;
                skeleton.setAttribute('aria-hidden', 'true');
                state.append(skeleton);
            });
        } else {
            const icon = document.createElement('span');
            icon.className = type === 'error' ? 'ui-error-state__icon' : 'ui-empty-state__icon';
            icon.setAttribute('aria-hidden', 'true');
            icon.innerHTML = `<svg class="icon"><use href="#icon-${type === 'error' ? 'alert-circle' : 'chart'}"></use></svg>`;
            const heading = document.createElement('strong');
            heading.textContent = title;
            const copy = document.createElement('p');
            copy.textContent = message;
            state.append(icon, heading, copy);
            if (onRetry) {
                const retry = document.createElement('button');
                retry.className = 'ui-button ui-button--outline ui-button--sm';
                retry.type = 'button';
                retry.textContent = 'Try again';
                retry.dataset.uiRetry = '';
                retry.dataset.uiRetryMode = 'event';
                retry.dataset.uiRetryTarget = 'background-tasks';
                retry.addEventListener('click', onRetry, { once: true });
                state.append(retry);
            }
        }

        list.append(state);
    };
    const render = (tasks) => {
        const active = tasks.filter((task) => ['queued', 'running'].includes(task.status));
        badge.textContent = String(active.length);
        badge.hidden = active.length === 0;
        summary.textContent = active.length ? `${active.length} active` : 'No active work';
        list.replaceChildren();
        if (tasks.length === 0) {
            renderState('empty', 'No background tasks', 'Queued imports, exports, reports, and notifications will appear here.');
            return;
        }
        tasks.slice(0, 8).forEach((task) => {
            const item = document.createElement('div');
            item.className = 'ex-background-task';
            const title = document.createElement('strong');
            title.textContent = label(task.type);
            const copy = document.createElement('small');
            copy.textContent = task.error || task.message || task.status;
            const percentage = Math.max(0, Math.min(100, Number(task.progress) || 0));
            const progress = document.createElement('div');
            progress.className = 'ui-progress ui-progress--sm';
            progress.dataset.uiProgress = 'true';
            const progressHeader = document.createElement('div');
            progressHeader.className = 'ui-progress__header';
            const progressLabel = document.createElement('span');
            progressLabel.className = 'ui-progress__label';
            progressLabel.textContent = 'Progress';
            const progressValue = document.createElement('span');
            progressValue.className = 'ui-progress__value';
            progressValue.textContent = `${percentage}%`;
            progressHeader.append(progressLabel, progressValue);
            const track = document.createElement('div');
            track.className = 'ui-progress__track';
            track.setAttribute('role', 'progressbar');
            track.setAttribute('aria-label', `${label(task.type)} progress`);
            track.setAttribute('aria-valuemin', '0');
            track.setAttribute('aria-valuemax', '100');
            track.setAttribute('aria-valuenow', String(percentage));
            const fill = document.createElement('i');
            fill.className = 'ui-progress__fill';
            fill.style.width = `${percentage}%`;
            track.append(fill);
            progress.append(progressHeader, track);
            item.append(title, copy, progress);
            if (task.download_url) {
                const link = document.createElement('a');
                link.href = task.download_url;
                link.textContent = 'Download result';
                item.append(link);
            }
            list.append(item);
        });
    };
    const refresh = async (showLoading = !hasLoaded) => {
        if (requestInFlight) return;
        requestInFlight = true;
        if (showLoading) renderState('loading', 'Loading background tasks', 'Checking queued work…');
        try {
            const response = await fetch('/api/v1/background-tasks?per_page=10', { credentials: 'same-origin', headers: headers() });
            if (!response.ok) throw new Error('The background task service is unavailable.');
            const payload = await response.json();
            render(Array.isArray(payload.data) ? payload.data : []);
            hasLoaded = true;
        } catch (error) {
            renderState('error', 'Unable to load tasks', error.message || 'Check your connection and try again.', () => refresh(true));
            summary.textContent = 'Unavailable';
        } finally {
            requestInFlight = false;
        }
    };
    refresh(true);
    window.setInterval(() => refresh(), 10000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh(false);
    });
};

document.addEventListener('DOMContentLoaded', () => {

initBackgroundTasks();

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
    input.addEventListener('input', debounce(() => {
        const query = input.value.trim().toLowerCase();
        input.closest('.figma-mobile-content')?.querySelectorAll('[data-mobile-record]').forEach(record => {
            record.hidden = !record.dataset.search.includes(query);
        });
    }, 150));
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

const mobileToggle = document.querySelector('[data-ex-mobile-toggle]');
const sidebar = document.querySelector('.ex-sidebar');

const syncMobileSidebar = () => {
    const mobile = window.innerWidth <= 1024;
    const open = document.body.classList.contains('ex-mobile-open');
    // An off-canvas sidebar is still in the tab order / accessibility tree
    // unless made inert while closed on small screens.
    sidebar?.toggleAttribute('inert', mobile && !open);
    sidebar?.setAttribute('aria-hidden', String(mobile && !open));
    document.body.classList.toggle('ex-scroll-lock', mobile && open);
    mobileToggle?.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
    mobileToggle?.setAttribute('aria-expanded', String(open));
};

const closeMobile = (restoreFocus = false) => {
    const wasOpen = document.body.classList.contains('ex-mobile-open');
    document.body.classList.remove('ex-mobile-open');
    syncMobileSidebar();
    if (restoreFocus && wasOpen) mobileToggle?.focus();
};

document.querySelector('[data-ex-mobile-toggle]')?.addEventListener('click', () => {
    if (window.innerWidth <= 1024) {
        document.body.classList.remove('ex-sidebar-collapsed');
        syncCollapseButton();
    }
    document.body.classList.toggle('ex-mobile-open');
    syncMobileSidebar();
    if (document.body.classList.contains('ex-mobile-open')) {
        sidebar?.querySelector('.ex-sidebar-close')?.focus();
    }
});

document.querySelector('[data-ex-scrim]')?.addEventListener('click', () => closeMobile(true));
document.querySelector('[data-ex-sidebar-close]')?.addEventListener('click', () => closeMobile(true));

sidebar?.querySelectorAll('a[href]').forEach((link) => link.addEventListener('click', () => {
    if (window.innerWidth <= 1024) closeMobile();
}));

let touchStart = null;
document.addEventListener('touchstart', (event) => {
    if (window.innerWidth > 1024 || event.touches.length !== 1) return;
    const target = event.target instanceof Element ? event.target : null;
    if (target?.closest('input, textarea, select, [class*="table-wrap"], [class*="table-wrapper"], .ui-modal__dialog, .ui-drawer')) return;
    touchStart = { x: event.touches[0].clientX, y: event.touches[0].clientY };
}, { passive: true });
document.addEventListener('touchend', (event) => {
    if (!touchStart || window.innerWidth > 1024 || event.changedTouches.length !== 1) return;
    const touch = event.changedTouches[0];
    const deltaX = touch.clientX - touchStart.x;
    const deltaY = touch.clientY - touchStart.y;
    const startedAtEdge = touchStart.x <= 28;
    touchStart = null;

    if (Math.abs(deltaX) < 56 || Math.abs(deltaX) <= Math.abs(deltaY) * 1.2) return;
    const open = document.body.classList.contains('ex-mobile-open');
    if (open && deltaX < 0) {
        closeMobile(true);
    } else if (!open && startedAtEdge && deltaX > 0) {
        document.body.classList.add('ex-mobile-open');
        syncMobileSidebar();
        sidebar?.querySelector('.ex-sidebar-close')?.focus();
    }
}, { passive: true });

window.matchMedia('(max-width: 1024px)').addEventListener('change', () => {
    if (window.innerWidth > 1024) {
        document.body.classList.remove('ex-mobile-open');
    }
    syncMobileSidebar();
});
syncMobileSidebar();

const menus = [...document.querySelectorAll('[data-ex-menu]')];

const closeMenus = (except = null) => {
    menus.forEach((menu) => {
        if (menu !== except) {
            const panel = menu.querySelector('[data-ex-menu-panel]');
            panel?.setAttribute('hidden', '');
            panel?.setAttribute('aria-hidden', 'true');
            panel?.setAttribute('inert', '');
            menu.querySelector('[data-ex-menu-toggle]')?.setAttribute('aria-expanded', 'false');
        }
    });
};

menus.forEach((menu, index) => {
    const toggle = menu.querySelector('[data-ex-menu-toggle]');
    const panel = menu.querySelector('[data-ex-menu-panel]');
    if (!toggle || !panel) return;
    panel.id ||= `ex-menu-panel-${index}`;
    toggle.setAttribute('aria-controls', panel.id);
    panel.setAttribute('aria-hidden', String(panel.hasAttribute('hidden')));
    panel.toggleAttribute('inert', panel.hasAttribute('hidden'));
    toggle.addEventListener('click', (event) => {
        event.stopPropagation();
        const willOpen = panel.hasAttribute('hidden');
        closeMenus(menu);
        panel.toggleAttribute('hidden', !willOpen);
        panel.setAttribute('aria-hidden', String(!willOpen));
        panel.toggleAttribute('inert', !willOpen);
        toggle.setAttribute('aria-expanded', String(willOpen));
    });
    panel.addEventListener('click', (event) => event.stopPropagation());
    // Keyboard navigation inside the open panel (APG menu-button pattern):
    // arrows/Home/End move between items, Escape closes and refocuses.
    panel.addEventListener('keydown', (event) => {
        const items = [...panel.querySelectorAll('a[href], button:not([disabled])')];
        if (items.length === 0) return;
        const index = items.indexOf(document.activeElement);
        if (event.key === 'Escape') {
            event.stopPropagation();
            panel.setAttribute('hidden', '');
            panel.setAttribute('aria-hidden', 'true');
            panel.setAttribute('inert', '');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.focus();
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const next = event.key === 'ArrowDown'
                ? items[(index + 1) % items.length]
                : items[(index - 1 + items.length) % items.length];
            next?.focus();
        } else if (event.key === 'Home') {
            event.preventDefault();
            items[0].focus();
        } else if (event.key === 'End') {
            event.preventDefault();
            items[items.length - 1].focus();
        }
    });
    toggle.addEventListener('keydown', (event) => {
        if (!['ArrowDown', 'ArrowRight', 'ArrowLeft'].includes(event.key)) return;
        if (event.key === 'ArrowLeft' && !panel.hasAttribute('hidden')) {
            event.preventDefault();
            panel.setAttribute('hidden', '');
            panel.setAttribute('aria-hidden', 'true');
            panel.setAttribute('inert', '');
            toggle.setAttribute('aria-expanded', 'false');
            return;
        }
        if (!['ArrowDown', 'ArrowRight'].includes(event.key) || !panel.hasAttribute('hidden')) return;
        event.preventDefault();
        closeMenus(menu);
        panel.removeAttribute('hidden');
        panel.setAttribute('aria-hidden', 'false');
        panel.removeAttribute('inert');
        toggle.setAttribute('aria-expanded', 'true');
        panel.querySelector('a[href], button:not([disabled])')?.focus();
    });
});

document.addEventListener('click', () => closeMenus());
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeMenus();
        closeMobile(true);
    }
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        const palette = document.querySelector('[data-cc-palette]');
        if (palette) {
            event.preventDefault();
            openCommandPalette();
        } else {
            const search = document.querySelector('[data-ex-search]');
            if (search) {
                event.preventDefault();
                search.focus();
            }
        }
    }
});

/* Animated KPI counters (respect reduced-motion via CSS media query elsewhere). */
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches || root.dataset.motion === 'reduced';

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

root.dataset.edunexaReady = 'true';

/* Topbar search filters the sidebar module links live (⌘K to focus). */
const searchInput = document.querySelector('[data-ex-search]');
if (searchInput) {
    searchInput.addEventListener('input', debounce(() => {
        const query = searchInput.value.trim().toLowerCase();
        document.querySelectorAll('[data-ex-nav-link]').forEach((link) => {
            const matches = query !== '' && link.textContent.toLowerCase().includes(query);
            link.hidden = query !== '' && !matches;

            // Highlight matching text via DOM nodes (never innerHTML)
            const span = link.querySelector('.ex-nav-link__label') ?? link.querySelector('span');
            if (span) {
                const text = span.textContent ?? '';
                span.replaceChildren();
                if (query && matches) {
                    const lowerText = text.toLowerCase();
                    const lowerQuery = query.toLowerCase();
                    let position = 0;
                    while (position < text.length) {
                        const matchIndex = lowerText.indexOf(lowerQuery, position);
                        if (matchIndex === -1) {
                            span.append(document.createTextNode(text.slice(position)));
                            break;
                        }
                        if (matchIndex > position) {
                            span.append(document.createTextNode(text.slice(position, matchIndex)));
                        }
                        const mark = document.createElement('mark');
                        mark.textContent = text.slice(matchIndex, matchIndex + lowerQuery.length);
                        span.append(mark);
                        position = matchIndex + lowerQuery.length;
                    }
                } else if (text !== '') {
                    span.append(document.createTextNode(text));
                }
            }
        });

        // Hide sections (and parent groups) with no visible links while filtering.
        document.querySelectorAll('.ex-nav__section').forEach((section) => {
            const links = section.querySelectorAll('[data-ex-nav-link]');
            if (links.length === 0) return;
            const anyVisible = [...links].some((link) => !link.hidden);
            section.hidden = query !== '' && !anyVisible;
            if (query !== '' && anyVisible) {
                section.classList.remove('collapsed');
                section.querySelector('[data-ex-section-toggle]')?.setAttribute('aria-expanded', 'true');
                section.querySelector('.ex-nav__section-content')?.removeAttribute('hidden');
            }
        });
    }, 120));
}

/* Section collapse/expand in sidebar. State is keyed by the section label
   (data-section-key), not its position, so menus stay correct when a role's
   groups are reordered or differ between workspaces. The section holding
   the current page is always expanded, whatever the saved state says. */
const saveSectionState = debounce((key, isCollapsed) => {
    try {
        const states = JSON.parse(localStorage.getItem('edunexa-section-states-v2') || '{}');
        states[key] = isCollapsed;
        localStorage.setItem('edunexa-section-states-v2', JSON.stringify(states));
    } catch { /* storage unavailable */ }
}, 100);

const sectionHasActiveLink = (section) => Boolean(
    section?.querySelector('[aria-current="page"], .is-active')
);

const expandSection = (section) => {
    section?.classList.remove('collapsed');
    section?.querySelector('[data-ex-section-toggle]')?.setAttribute('aria-expanded', 'true');
    section?.querySelector('.ex-nav__section-content')?.removeAttribute('hidden');
};

document.querySelectorAll('[data-ex-section-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const section = button.closest('.ex-nav__section');
        const content = section?.querySelector('.ex-nav__section-content');
        const isCollapsed = section?.classList.toggle('collapsed');
        button.setAttribute('aria-expanded', String(!isCollapsed));
        if (content) {
            content.hidden = isCollapsed;
        }
        const key = section?.dataset.sectionKey;
        if (key !== undefined) {
            saveSectionState(key, isCollapsed);
        }
    });
});

// Restore section collapse states (never for the active section).
try {
    const states = JSON.parse(localStorage.getItem('edunexa-section-states-v2') || '{}');
    document.querySelectorAll('.ex-nav__section[data-section-key]').forEach((section) => {
        if (states[section.dataset.sectionKey] && !sectionHasActiveLink(section)) {
            section.classList.add('collapsed');
            const btn = section.querySelector('[data-ex-section-toggle]');
            const content = section.querySelector('.ex-nav__section-content');
            btn?.setAttribute('aria-expanded', 'false');
            content?.setAttribute('hidden', '');
        }
    });
} catch { /* storage unavailable */ }

/* Sidebar scroll memory: returning from a module keeps your place in the
   menu, and the current page's link is scrolled into view either way. */
const navScroll = document.querySelector('.ex-nav');
if (navScroll && navScroll.scrollHeight > navScroll.clientHeight) {
    const scrollKey = 'cc-nav-scroll';
    try {
        const saved = Number(sessionStorage.getItem(scrollKey));
        if (Number.isFinite(saved) && saved > 0) {
            navScroll.scrollTop = saved;
        }
    } catch { /* storage unavailable */ }

    const activeLink = navScroll.querySelector('[aria-current="page"]');
    if (activeLink) {
        const navRect = navScroll.getBoundingClientRect();
        const linkRect = activeLink.getBoundingClientRect();
        if (linkRect.top < navRect.top || linkRect.bottom > navRect.bottom) {
            navScroll.scrollTop += linkRect.top - navRect.top - (navRect.height / 2) + (linkRect.height / 2);
        }
    }

    navScroll.addEventListener('scroll', debounce(() => {
        try { sessionStorage.setItem(scrollKey, String(Math.round(navScroll.scrollTop))); } catch { /* storage unavailable */ }
    }, 150), { passive: true });
}

/* Documented shell shortcuts (see the ? help panel): Ctrl+B collapse,
   Alt+1-9 jump to a menu section, / focuses search, N opens Create,
   Ctrl+S submits the current form. Plain-key shortcuts never fire while
   typing in a field. */
document.addEventListener('keydown', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    const isTyping = Boolean(target?.closest('input, textarea, select, [contenteditable="true"]'));

    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'b' && window.innerWidth > 1024) {
        event.preventDefault();
        collapseButton?.click();
        return;
    }

    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
        const form = target?.closest('form') ?? document.querySelector('.ex-content form, main form');
        if (form) {
            event.preventDefault();
            form.requestSubmit();
        }
        return;
    }

    if (event.altKey && /^[1-9]$/.test(event.key)) {
        const sections = [...document.querySelectorAll('.ex-nav__section')];
        const section = sections[Number(event.key) - 1];
        if (section) {
            event.preventDefault();
            expandSection(section);
            saveSectionState(section.dataset.sectionKey, false);
            section.querySelector('.ex-nav__section-content a[href], .ex-nav__section-content button')?.focus();
        }
        return;
    }

    if (isTyping || event.ctrlKey || event.metaKey || event.altKey) {
        return;
    }

    if (event.key === '/') {
        const search = document.querySelector('[data-ex-search]');
        if (search) {
            event.preventDefault();
            search.focus();
            search.select();
        }
    } else if (event.key.toLowerCase() === 'n') {
        document.querySelector('[data-ex-create-btn], [aria-label="Create"]')?.click();
    }
});

document.querySelectorAll('[data-cc-open-palette]').forEach((button) => {
    button.addEventListener('click', () => openCommandPalette());
});

})(); // End DOMContentLoaded

/* Keyboard shortcuts help panel (Shift+? or Ctrl+Shift+?) */
const shortcutsPanel = document.querySelector('[data-cc-shortcuts-panel]');
let shortcutsPreviousFocus = null;
const openShortcuts = () => {
    if (shortcutsPanel) {
        shortcutsPreviousFocus = document.activeElement;
        shortcutsPanel.removeAttribute('hidden');
        shortcutsPanel.setAttribute('aria-hidden', 'false');
        shortcutsPanel.removeAttribute('inert');
        shortcutsPanel.querySelector('[data-cc-shortcuts-close]')?.focus();
    }
};
const closeShortcuts = (restoreFocus = false) => {
    if (shortcutsPanel) {
        shortcutsPanel.setAttribute('hidden', '');
        shortcutsPanel.setAttribute('aria-hidden', 'true');
        shortcutsPanel.setAttribute('inert', '');
        if (restoreFocus) shortcutsPreviousFocus?.focus?.();
    }
};

shortcutsPanel?.querySelector('[role="dialog"]')?.addEventListener('keydown', (event) => {
    if (event.key !== 'Tab') return;
    const dialog = event.currentTarget;
    const focusable = [...dialog.querySelectorAll('button:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])')];
    const first = focusable.at(0);
    const last = focusable.at(-1);
    if (!first || !last) return;
    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
});

document.addEventListener('keydown', (event) => {
    // Shift+? or Ctrl+Shift+? to open shortcuts
    if ((event.shiftKey && event.key === '?') || (event.ctrlKey && event.shiftKey && event.key === '?')) {
        event.preventDefault();
        openShortcuts();
    }
    // Escape to close shortcuts panel
    if (event.key === 'Escape' && shortcutsPanel && !shortcutsPanel.hasAttribute('hidden')) {
        closeShortcuts(true);
    }
});

shortcutsPanel?.querySelector('[data-cc-shortcuts-close]')?.addEventListener('click', () => closeShortcuts(true));
shortcutsPanel?.querySelector('[data-cc-shortcuts-backdrop]')?.addEventListener('click', () => closeShortcuts(true));

document.querySelector('[data-cc-shortcuts-trigger]')?.addEventListener('click', () => openShortcuts());

/* Tenant/school switchers in the shell top bar submit on change. */
document.querySelectorAll('[data-ex-auto-submit]').forEach((select) => {
    select.addEventListener('change', () => select.form?.requestSubmit());
});

/* Auth workspace chooser buttons (no inline handlers). */
document.querySelectorAll('[data-en-workspace][data-href]').forEach((button) => {
    button.addEventListener('click', () => {
        window.location.href = button.dataset.href;
    });
});

/* ============================================================================
 * Calm Command Center shell layer (presentation-only enhancements).
 * Everything below is progressive: without JS the shell, URLs, labels and
 * form fields behave exactly as before.
 * ========================================================================== */

const storage = {
    get(key, fallback = null) {
        try {
            const value = localStorage.getItem(key);
            return value === null ? fallback : JSON.parse(value);
        } catch {
            return fallback;
        }
    },
    set(key, value) {
        try { localStorage.setItem(key, JSON.stringify(value)); } catch { /* storage unavailable */ }
    },
    remove(key) {
        try { localStorage.removeItem(key); } catch { /* storage unavailable */ }
    },
};

/* ---- Realtime workspace signals: safe polling fallback for every shell ---- */
const initRealtimeUpdates = () => {
    const page = document.body;
    const notificationUrl = page?.dataset.realtimeNotificationsUrl;
    const approvalUrl = page?.dataset.realtimeApprovalsUrl;
    const supportUrl = page?.dataset.realtimeSupportUrl;
    const paymentUrl = page?.dataset.realtimePaymentsUrl;
    const platformWorkspace = page?.dataset.exWorkspaceKey === 'platform';
    const supportHref = platformWorkspace ? '/support-tickets?workspace=platform' : '/help-desk/tickets';
    const paymentHref = platformWorkspace ? '/payments?workspace=platform' : '/finance/payments';
    const notificationBadge = document.querySelector('[data-realtime-notification-badge]');
    const feedCount = document.querySelector('[data-realtime-feed-count]');
    const queue = document.querySelector('[data-realtime-queue]');
    if (!page || (!notificationUrl && !approvalUrl && !supportUrl && !paymentUrl)) return;

    const headers = () => {
        const token = document.querySelector('meta[name="api-token"]')?.content;
        return token ? { Accept: 'application/json', Authorization: `Bearer ${token}` } : { Accept: 'application/json' };
    };
    const unwrapPage = (payload) => {
        const data = payload?.data;
        if (Array.isArray(data)) return { count: Number(payload?.total ?? payload?.meta?.total ?? data.length), latest: data[0] };
        if (data && typeof data === 'object') {
            if (Array.isArray(data.data)) return { count: Number(data.total ?? data.meta?.total ?? data.data.length), latest: data.data[0] };
            return { count: Number(data.total ?? data.meta?.total ?? 0), latest: data };
        }
        if (Array.isArray(payload)) return { count: payload.length, latest: payload[0] };
        return { count: Number(payload?.total ?? payload?.meta?.total ?? 0), latest: null };
    };
    const read = async (url) => {
        if (!url) return null;
        const response = await fetch(url, { credentials: 'same-origin', headers: headers() });
        if (!response.ok) return null;
        return response.json();
    };
    const state = new Map();
    const lastToastAt = new Map();
    let requestInFlight = false;
    let initialized = false;
    const setState = (key, value) => {
        const previous = state.get(key);
        state.set(key, value);
        return previous !== undefined && previous !== value;
    };
    const renderQueue = (entries) => {
        if (!queue) return;
        queue.replaceChildren();
        const visible = entries.filter((entry) => entry.value !== null && (entry.value > 0 || entry.detail));
        queue.hidden = visible.length === 0;
        visible.forEach((entry) => {
            const link = document.createElement('a');
            link.className = 'ex-realtime-queue__item';
            link.href = entry.href;
            const label = document.createElement('strong');
            label.textContent = entry.label;
            const detail = document.createElement('small');
            detail.textContent = entry.detail || `${entry.value} open`;
            link.append(label, detail);
            queue.append(link);
        });
    };
    const refresh = async () => {
        if (document.hidden) return;
        if (requestInFlight) return;
        requestInFlight = true;
        await Promise.all([
            read(notificationUrl), read(approvalUrl), read(supportUrl), read(paymentUrl),
        ]).then(([notifications, approvals, support, payments]) => {
            const unread = Number(notifications?.meta?.unread_count ?? notifications?.unread_count ?? 0);
            const approvalPage = unwrapPage(approvals);
            const supportPage = unwrapPage(support);
            const paymentPage = unwrapPage(payments);
            const base = Number(feedCount?.dataset.realtimeBase || 0);
            const total = notifications === null
                ? base
                : unread + Math.max(0, base - Number(notifications?.meta?.unread_count ?? base));
            if (notificationBadge) {
                notificationBadge.textContent = String(total);
                notificationBadge.hidden = total === 0;
            }
            if (feedCount) feedCount.textContent = `${total} open`;

            const entries = [
                { key: 'approvals', label: 'Approval queue', value: approvals ? approvalPage.count : null, detail: approvals ? `${approvalPage.count} pending request${approvalPage.count === 1 ? '' : 's'}` : '', href: '/approval-requests' },
                { key: 'support', label: 'Support tickets', value: support ? supportPage.count : null, detail: support ? `${supportPage.count} ticket${supportPage.count === 1 ? '' : 's'} in view` : '', href: supportHref },
                { key: 'payments', label: 'Payment status', value: payments ? 1 : null, detail: payments && paymentPage.latest?.status ? `Latest: ${String(paymentPage.latest.status).replaceAll('_', ' ')}` : '', href: paymentHref },
            ];
            renderQueue(entries);
            entries.forEach((entry) => {
                const changed = setState(entry.key, entry.detail || entry.value);
                const toastKey = `${entry.key}:${entry.detail}`;
                const canToast = initialized && (Date.now() - (lastToastAt.get(toastKey) || 0)) > 30000;
                if (changed && canToast && entry.key !== 'payments' && entry.value > 0) {
                    lastToastAt.set(toastKey, Date.now());
                    window.EdunexaUI?.toast(`${entry.label}: ${entry.detail}`, 'info');
                }
            });
            initialized = true;
        }).catch(() => {
            // A failed signal refresh should not interrupt the workspace shell.
        }).finally(() => {
            requestInFlight = false;
        });
    };

    refresh();
    window.setInterval(refresh, 20000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh();
    });
};

initRealtimeUpdates();

/* ---- Personalized navigation: pin and hide only permission-filtered links ---- */
const initNavigationPreferences = () => {
    const nav = document.querySelector('[data-nav-workspace]');
    const customize = document.querySelector('[data-nav-customize]');
    if (!nav || !customize) return;

    const links = [...nav.querySelectorAll('[data-ex-nav-link][data-nav-key]')];
    const uniqueLinks = [...new Map(links.map((link) => [link.dataset.navKey, link])).values()];
    const parseList = (value) => {
        try {
            const parsed = JSON.parse(value || '[]');
            return new Set(Array.isArray(parsed) ? parsed.filter((item) => typeof item === 'string') : []);
        } catch {
            return new Set();
        }
    };
    const pinned = parseList(nav.dataset.navPinned);
    const hidden = parseList(nav.dataset.navHidden);
    const activeKeys = new Set(links.filter((link) => link.matches('[aria-current="page"], .is-active')).map((link) => link.dataset.navKey));
    let dialog;

    const apply = () => {
        links.forEach((link) => {
            const key = link.dataset.navKey;
            const shouldHide = hidden.has(key) && !activeKeys.has(key);
            link.hidden = shouldHide;
            link.classList.toggle('is-pinned', pinned.has(key));
        });
        nav.querySelectorAll('.ex-nav__section').forEach((section) => {
            const visibleLink = [...section.querySelectorAll('[data-ex-nav-link]')].some((link) => !link.hidden && !link.closest('[hidden]'));
            section.hidden = !visibleLink;
        });
    };
    const persist = async () => {
        const body = JSON.stringify({ navigation: { workspace: nav.dataset.navWorkspace, pinned: [...pinned], hidden: [...hidden] } });
        const response = await fetch('/account/navigation', {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body,
        });
        if (!response.ok) throw new Error('Navigation preferences could not be saved.');
    };
    const close = () => {
        dialog?.remove();
        dialog = null;
        customize.focus();
    };
    const renderDialog = () => {
        dialog?.remove();
        dialog = document.createElement('div');
        dialog.className = 'ui-navigation-dialog';
        dialog.innerHTML = `
            <div class="ui-navigation-dialog__backdrop" data-nav-close></div>
            <section class="ui-navigation-dialog__panel" role="dialog" aria-modal="true" aria-labelledby="navigation-dialog-title">
                <header class="ui-navigation-dialog__header"><div><span class="ui-global-dialog__eyebrow">Workspace navigation</span><h2 id="navigation-dialog-title">Customize your modules</h2><p>Pin favorites or hide modules you do not use. Permissions still control access.</p></div><button class="ui-navigation-dialog__close" type="button" data-nav-close aria-label="Close navigation preferences">×</button></header>
                <div class="ui-navigation-dialog__list" data-nav-preference-list></div>
                <footer class="ui-navigation-dialog__footer"><span data-nav-save-status aria-live="polite"></span><button class="ui-button ui-button--outline" type="button" data-nav-close>Cancel</button><button class="ui-button ui-button--primary" type="button" data-nav-save>Save navigation</button></footer>
            </section>`;
        document.body.append(dialog);
        const list = dialog.querySelector('[data-nav-preference-list]');
        uniqueLinks.forEach((link) => {
            const key = link.dataset.navKey;
            const row = document.createElement('div');
            row.className = 'ui-navigation-dialog__item';
            const label = document.createElement('label');
            label.className = 'ui-navigation-dialog__visibility';
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.checked = !hidden.has(key) || activeKeys.has(key);
            checkbox.disabled = activeKeys.has(key);
            checkbox.title = checkbox.disabled ? 'The current module cannot be hidden.' : 'Show this module';
            checkbox.addEventListener('change', () => {
                if (checkbox.checked) hidden.delete(key); else hidden.add(key);
            });
            const copy = document.createElement('span');
            copy.textContent = link.querySelector('.ex-nav-link__label')?.textContent.trim() || link.getAttribute('aria-label') || key;
            label.append(checkbox, copy);
            const pin = document.createElement('button');
            pin.type = 'button';
            pin.className = 'ui-navigation-dialog__pin';
            pin.setAttribute('aria-pressed', String(pinned.has(key)));
            pin.textContent = pinned.has(key) ? '★ Pinned' : '☆ Pin';
            pin.addEventListener('click', () => {
                if (pinned.has(key)) pinned.delete(key); else pinned.add(key);
                pin.setAttribute('aria-pressed', String(pinned.has(key)));
                pin.textContent = pinned.has(key) ? '★ Pinned' : '☆ Pin';
            });
            row.append(label, pin);
            list.append(row);
        });
        dialog.querySelectorAll('[data-nav-close]').forEach((button) => button.addEventListener('click', close));
        dialog.querySelector('[data-nav-save]')?.addEventListener('click', async () => {
            const saveButton = dialog.querySelector('[data-nav-save]');
            const status = dialog.querySelector('[data-nav-save-status]');
            saveButton.disabled = true;
            status.textContent = 'Saving…';
            try {
                await persist();
                nav.dataset.navPinned = JSON.stringify([...pinned]);
                nav.dataset.navHidden = JSON.stringify([...hidden]);
                apply();
                status.textContent = 'Saved';
                window.EdunexaUI?.toast('Navigation preferences saved.', 'success');
                window.setTimeout(close, 350);
            } catch (error) {
                saveButton.disabled = false;
                status.textContent = error.message;
            }
        });
        dialog.querySelector('[data-nav-close]')?.focus();
    };

    customize.addEventListener('click', renderDialog);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && dialog) close();
    });
    apply();
};

initNavigationPreferences();

const toast = (message, type = 'success') => window.EdunexaUI?.toast?.(message, type);

/* ---- Display preferences: density + motion (pre-paint in workspace-theme) ---- */
const syncPreferenceButtons = () => {
    document.querySelectorAll('[data-cc-density-btn]').forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.ccDensityBtn === root.dataset.density));
    });
    document.querySelectorAll('[data-cc-motion-btn]').forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.ccMotionBtn === root.dataset.motion));
    });
};
syncPreferenceButtons();

document.querySelectorAll('[data-cc-density-btn]').forEach((button) => {
    button.addEventListener('click', () => {
        root.dataset.density = button.dataset.ccDensityBtn;
        // Stored raw (not JSON) to match the pre-paint reader in
        // partials/workspace-theme.blade.php.
        try { localStorage.setItem('cc-density', root.dataset.density); } catch { /* storage unavailable */ }
        syncPreferenceButtons();
    });
});

document.querySelectorAll('[data-cc-motion-btn]').forEach((button) => {
    button.addEventListener('click', () => {
        root.dataset.motion = button.dataset.ccMotionBtn;
        try { localStorage.setItem('cc-motion', root.dataset.motion); } catch { /* storage unavailable */ }
        syncPreferenceButtons();
    });
});

document.querySelector('[data-cc-reset-layout]')?.addEventListener('click', () => {
    storage.remove('cc-recents');
    storage.remove('cc-hidden-widgets');
    toast('Personal layout preferences reset.');
});

/* Personalizable cards: views opt in with [data-cc-widget="key"]; hidden
 * keys persist until the visitor resets them above. */
const hiddenWidgets = storage.get('cc-hidden-widgets', []);
document.querySelectorAll('[data-cc-widget]').forEach((widget) => {
    if (hiddenWidgets.includes(widget.dataset.ccWidget)) {
        widget.hidden = true;
    }
});

/* ---- Recently used destinations (localStorage, newest first) ---- */
const RECENT_LIMIT = 6;
const readRecents = () => {
    const recents = storage.get('cc-recents', []);
    return Array.isArray(recents) ? recents.filter((item) => item && item.href && item.label) : [];
};

const recordRecent = (label, href, group = 'Workspace') => {
    const cleanLabel = (label || '').trim().replace(/\s+/g, ' ');
    if (!cleanLabel || !href || href === '#') return;
    const recents = readRecents().filter((item) => item.href !== href);
    recents.unshift({ label: cleanLabel, href, group, ts: Date.now() });
    storage.set('cc-recents', recents.slice(0, RECENT_LIMIT));
};

document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-ex-nav-link]');
    if (!link) return;
    const section = link.closest('.ex-nav__section');
    const group = section?.querySelector('.ex-nav__label')?.textContent?.trim() || 'Workspace';
    recordRecent(link.textContent, link.getAttribute('href'), group);
});

/* Dashboard-home "Recently used" strip, fed by the same recents. */
const recentsSection = document.querySelector('[data-cc-recents]');
const recentsList = document.querySelector('[data-cc-recents-list]');
if (recentsSection && recentsList && readRecents().length > 0) {
    readRecents().forEach((recent) => {
        const chip = document.createElement('a');
        chip.className = 'ex-recents__chip';
        chip.href = recent.href;
        chip.textContent = recent.label;
        recentsList.append(chip);
    });
    recentsSection.hidden = false;
}

/* ---- Command palette: permission-filtered destinations + live records ---- */
const palette = document.querySelector('[data-cc-palette]');
const paletteInput = palette?.querySelector('[data-cc-palette-input]');
const paletteList = palette?.querySelector('[data-cc-palette-list]');
const paletteSearchUrl = palette?.dataset.ccPaletteSearchUrl;
let paletteItems = [];
let paletteActive = 0;
let palettePreviousFocus = null;
let paletteRequestController = null;
let paletteRequestToken = 0;

const paletteGroupFor = (link) => {
    const section = link.closest('.ex-nav__section');
    return section?.querySelector('.ex-nav__label')?.textContent?.trim() || 'Workspace';
};

const paletteIconFor = (link) => link.querySelector('use')?.getAttribute('href')?.replace('#icon-', '') || 'search';

const paletteTypeFor = (label, group) => /setting|configuration|preference|security|branding/i.test(label + ' ' + group)
    ? 'Setting'
    : 'Module';

const collectPaletteItems = () => {
    const items = [];
    const seen = new Set();
    const push = ({ label, href, group, type = 'Module', icon = 'search', subtitle = '', keywords = '' }) => {
        const clean = (label || '').trim().replace(/\s+/g, ' ');
        if (!clean || !href || href === '#' || seen.has(href)) return;
        seen.add(href);
        items.push({
            label: clean,
            href,
            group,
            type,
            icon,
            subtitle,
            keywords: (clean + ' ' + group + ' ' + keywords).toLowerCase(),
        });
    };

    document.querySelectorAll('[data-ex-nav-link][href]').forEach((link) => {
        const label = link.textContent;
        const group = paletteGroupFor(link);
        push({
            label,
            href: link.getAttribute('href'),
            group,
            type: paletteTypeFor(label, group),
            icon: paletteIconFor(link),
            keywords: (link.getAttribute('aria-label') || '') + ' ' + (link.getAttribute('href') || ''),
        });
    });
    document.querySelectorAll('[data-ex-menu-panel]').forEach((panel) => {
        if (!/quick (create|actions)|quick actions|^add |^create /i.test(panel.querySelector('.ex-menu-panel__head')?.textContent || '')) return;
        panel.querySelectorAll('a[href]').forEach((link) => {
            push({
                label: link.textContent,
                href: link.getAttribute('href'),
                group: 'Quick actions',
                type: 'Action',
                icon: paletteIconFor(link),
                keywords: (link.getAttribute('aria-label') || '') + ' ' + (link.getAttribute('href') || ''),
            });
        });
    });

    return items;
};

const paletteRemoteItems = async (query) => {
    if (!paletteSearchUrl || query.length < 2) return [];

    paletteRequestController?.abort();
    paletteRequestController = new AbortController();
    const requestToken = ++paletteRequestToken;
    const url = new URL(paletteSearchUrl, window.location.origin);
    url.searchParams.set('q', query);

    try {
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            signal: paletteRequestController.signal,
        });
        if (!response.ok) throw new Error('Command palette search failed');
        const payload = await response.json();
        if (requestToken !== paletteRequestToken) return [];

        return (Array.isArray(payload.data) ? payload.data : []).map((result) => ({
            label: result.title || 'Untitled result',
            href: result.href || '#',
            group: result.type || 'Records',
            type: result.type || 'Record',
            icon: result.icon || 'search',
            subtitle: result.subtitle || '',
            keywords: (result.title || '') + ' ' + (result.subtitle || '') + ' ' + (result.type || ''),
        }));
    } catch (error) {
        if (error.name === 'AbortError') return [];
        return [];
    }
};

const renderPalette = (query, remoteItems = []) => {
    if (!paletteList) return;
    const needle = query.trim().toLowerCase();
    const recents = readRecents();
    const recentHrefs = new Set(recents.map((item) => item.href));
    const matches = needle
        ? paletteItems.filter((item) => item.keywords.includes(needle))
        : [];
    const remoteMatches = needle
        ? remoteItems.filter((item) => item.keywords.toLowerCase().includes(needle) || item.label.toLowerCase().includes(needle))
        : [];
    const source = [...matches, ...remoteMatches].filter((item, index, all) => all.findIndex((candidate) => candidate.href === item.href) === index);

    const groups = [];
    if (!needle && recents.length > 0) {
        groups.push({
            label: 'Recently used',
            items: recents
                .filter((item) => paletteItems.some((candidate) => candidate.href === item.href))
                .map((item) => ({ ...item, type: 'Recent', icon: item.icon || 'history', keywords: item.label.toLowerCase() })),
        });
    }
    const filteredSource = needle ? source : paletteItems;
    filteredSource.forEach((item) => {
        if (!needle && recentHrefs.has(item.href)) return;
        let group = groups.find((candidate) => candidate.label === item.group);
        if (!group) {
            group = { label: item.group, items: [] };
            groups.push(group);
        }
        group.items.push(item);
    });

    paletteList.replaceChildren();
    let index = 0;
    groups.forEach((group) => {
        if (group.items.length === 0) return;
        const heading = document.createElement('li');
        heading.className = 'ui-command-palette__group';
        heading.setAttribute('role', 'presentation');
        heading.textContent = group.label;
        paletteList.append(heading);
        group.items.forEach((item) => {
            const entry = document.createElement('li');
            entry.id = `cc-palette-item-${index}`;
            entry.className = 'ui-command-palette__item';
            entry.setAttribute('role', 'option');
            entry.setAttribute('aria-selected', String(index === paletteActive));
            entry.dataset.href = item.href;
            entry.dataset.group = item.group || item.type || 'Workspace';
            entry.dataset.index = String(index);
            const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            icon.classList.add('icon');
            icon.setAttribute('aria-hidden', 'true');
            const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
            use.setAttribute('href', '#icon-' + (item.icon || 'search'));
            icon.append(use);
            const copy = document.createElement('span');
            const title = document.createElement('strong');
            title.textContent = item.label;
            copy.append(title);
            if (item.subtitle || (item.group && item.group !== group.label)) {
                const meta = document.createElement('small');
                meta.textContent = item.subtitle || item.group;
                copy.append(meta);
            }
            entry.append(icon, copy);
            entry.addEventListener('mouseenter', () => setPaletteActive(index, false));
            entry.addEventListener('click', () => choosePaletteItem(index));
            paletteList.append(entry);
            index += 1;
        });
    });

    paletteInput?.setAttribute('aria-activedescendant', index > 0 ? `cc-palette-item-${paletteActive}` : '');
    if (index === 0) {
        const empty = document.createElement('li');
        empty.className = 'ui-command-palette__empty';
        empty.textContent = needle
            ? 'No matching users, schools, modules, settings, or actions.'
            : 'No modules or actions are available for this account.';
        paletteList.append(empty);
    }
};

const setPaletteActive = (index, focusInput = true) => {
    const entries = [...paletteList.querySelectorAll('.ui-command-palette__item')];
    if (entries.length === 0) return;
    paletteActive = ((index % entries.length) + entries.length) % entries.length;
    entries.forEach((entry, candidate) => {
        entry.setAttribute('aria-selected', String(candidate === paletteActive));
        entry.scrollIntoView({ block: 'nearest' });
    });
    paletteInput?.setAttribute('aria-activedescendant', entries[paletteActive].id);
    if (focusInput) paletteInput?.focus();
};

const choosePaletteItem = (index = paletteActive) => {
    const entry = paletteList?.querySelectorAll('.ui-command-palette__item')[index];
    if (!entry) return;
    const label = entry.querySelector('strong')?.textContent || '';
    recordRecent(label, entry.dataset.href, entry.dataset.group || 'Workspace');
    window.location.href = entry.dataset.href;
};

function openCommandPalette() {
    if (!palette || !paletteInput) return;
    paletteItems = collectPaletteItems();
    paletteActive = 0;
    palettePreviousFocus = document.activeElement;
    palette.hidden = false;
    palette.setAttribute('aria-hidden', 'false');
    palette.removeAttribute('inert');
    document.body.classList.add('modal-open');
    paletteInput.value = '';
    renderPalette('');
    setPaletteActive(0, false);
    paletteInput.focus();
}

const closeCommandPalette = () => {
    if (!palette || palette.hidden) return;
    paletteRequestController?.abort();
    paletteRequestToken += 1;
    palette.hidden = true;
    palette.setAttribute('aria-hidden', 'true');
    palette.setAttribute('inert', '');
    document.body.classList.remove('modal-open');
    palettePreviousFocus?.focus?.();
};

palette?.querySelector('[data-cc-palette-close]')?.addEventListener('click', closeCommandPalette);
paletteInput?.addEventListener('input', () => {
    paletteActive = 0;
    renderPalette(paletteInput.value);
    void paletteRemoteItems(paletteInput.value.trim().toLowerCase()).then((items) => {
        if (!palette.hidden && paletteInput.value.trim().length >= 2) {
            paletteActive = 0;
            renderPalette(paletteInput.value, items);
        }
    });
});
paletteInput?.addEventListener('keydown', (event) => {
    if (event.key === 'Tab') {
        // Modal dialog: keep focus on the input instead of tabbing into the
        // background page (palette items are activated via arrows/Enter).
        event.preventDefault();
        paletteInput.focus();
    } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        setPaletteActive(paletteActive + (event.key === 'ArrowDown' ? 1 : -1));
    } else if (event.key === 'Enter') {
        event.preventDefault();
        choosePaletteItem();
    } else if (event.key === 'Escape') {
        event.preventDefault();
        closeCommandPalette();
    } else if (event.key === 'Home') {
        event.preventDefault();
        setPaletteActive(0);
    } else if (event.key === 'End') {
        event.preventDefault();
        setPaletteActive(Number.MAX_SAFE_INTEGER);
    }
});

/* ---- Drawer (contextual help / detail panels) ---- */
let drawerTrigger = null;
const drawerMotionOk = () => !window.matchMedia('(prefers-reduced-motion: reduce)').matches && root.dataset.motion !== 'reduced';

const openDrawer = (id, trigger) => {
    const drawer = document.getElementById(id);
    const backdrop = document.querySelector(`[data-cc-drawer-backdrop="${id}"]`);
    if (!drawer) return;
    drawerTrigger = trigger || document.activeElement;
    drawer.hidden = false;
    drawer.setAttribute('aria-hidden', 'false');
    drawer.removeAttribute('inert');
    if (backdrop) backdrop.hidden = false;
    requestAnimationFrame(() => drawer.classList.add('is-open'));
    drawer.querySelector('[data-cc-drawer-close]')?.focus();
};

const closeDrawer = (drawer) => {
    if (!drawer || drawer.hidden) return;
    drawer.classList.remove('is-open');
    drawer.setAttribute('aria-hidden', 'true');
    drawer.setAttribute('inert', '');
    const backdrop = document.querySelector(`[data-cc-drawer-backdrop="${drawer.id}"]`);
    const finish = () => {
        drawer.hidden = true;
        if (backdrop) backdrop.hidden = true;
        drawerTrigger?.focus?.();
    };
    if (drawerMotionOk()) {
        window.setTimeout(finish, 220);
    } else {
        finish();
    }
};

document.querySelectorAll('[data-cc-drawer-open]').forEach((button) => {
    button.addEventListener('click', () => openDrawer(button.dataset.ccDrawerOpen, button));
});
document.querySelectorAll('[data-cc-drawer-close]').forEach((button) => {
    button.addEventListener('click', () => closeDrawer(document.getElementById(button.dataset.ccDrawerClose)));
});
document.querySelectorAll('[data-cc-drawer-backdrop]').forEach((backdrop) => {
    backdrop.addEventListener('click', () => closeDrawer(document.getElementById(backdrop.dataset.ccDrawerBackdrop)));
});
document.querySelectorAll('[data-cc-drawer]').forEach((drawer) => {
    drawer.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;
        const focusable = [...drawer.querySelectorAll('button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')];
        const first = focusable.at(0);
        const last = focusable.at(-1);
        if (!first || !last) return;
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
});
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('[data-cc-drawer]:not([hidden])').forEach(closeDrawer);
});

/* ---- Saved views for filter bars (localStorage per path) ---- */
document.querySelectorAll('form[data-cc-filter-bar]').forEach((form) => {
    const key = `cc-views:${window.location.pathname}`;
    const select = form.querySelector('[data-cc-saved-views]');
    const readViews = () => {
        const views = storage.get(key, {});
        return views && typeof views === 'object' ? views : {};
    };
    const populate = () => {
        if (!select) return;
        const views = readViews();
        select.replaceChildren(new Option('Saved views', ''));
        Object.keys(views).forEach((name) => select.append(new Option(name, name)));
    };
    populate();

    const currentValues = () => Object.fromEntries(
        [...new FormData(form).entries()].filter(([name]) => name !== '_token' && !name.startsWith('_')),
    );

    form.querySelector('[data-cc-save-view]')?.addEventListener('click', async () => {
        let name = null;
        if (window.EdunexaUI?.form) {
            const result = await window.EdunexaUI.form({
                heading: 'Save this view',
                message: 'Saved views stay on this device and can be reapplied from the filter bar.',
                action: 'Save view',
                fields: [{ label: 'View name', name: 'name', required: true }],
            });
            name = result?.name?.trim();
        } else {
            name = window.prompt('View name');
        }
        if (!name) return;
        const views = readViews();
        views[name] = currentValues();
        storage.set(key, views);
        populate();
        if (select) select.value = name;
        toast(`View “${name}” saved.`);
    });

    select?.addEventListener('change', () => {
        const values = readViews()[select.value];
        if (!values) return;
        Object.entries(values).forEach(([name, value]) => {
            form.querySelectorAll(`[name="${CSS.escape(name)}"]`).forEach((field) => {
                if (field.type === 'checkbox' || field.type === 'radio') {
                    field.checked = field.value === value;
                } else {
                    field.value = value;
                }
            });
        });
        form.requestSubmit();
    });
});

/* ---- Tables: select-all, bulk bar, explicit confirmation ---- */
document.querySelectorAll('[data-cc-bulk-scope]').forEach((scope) => {
    const bar = scope.querySelector('[data-cc-bulk-bar]');
    const countLabel = bar?.querySelector('[data-cc-bulk-count]');
    const rowInputs = () => [...scope.querySelectorAll('.ex-table-row-checkbox, tbody input[type="checkbox"][name$="[]"]')]
        .filter((input) => !input.closest('[data-cc-bulk-bar]'));
    const selectAll = scope.querySelector('.ex-table-select-all, [data-cc-select-all]');

    const sync = () => {
        const inputs = rowInputs();
        const checked = inputs.filter((input) => input.checked);
        if (bar) {
            bar.hidden = checked.length === 0;
            if (countLabel) countLabel.textContent = `${checked.length} selected`;
        }
        if (selectAll) {
            selectAll.checked = inputs.length > 0 && checked.length === inputs.length;
            selectAll.indeterminate = checked.length > 0 && checked.length < inputs.length;
        }
    };

    selectAll?.addEventListener('change', () => {
        rowInputs().forEach((input) => { input.checked = selectAll.checked; });
        sync();
    });
    scope.addEventListener('change', (event) => {
        if (event.target.matches('.ex-table-row-checkbox, tbody input[type="checkbox"]')) sync();
    });
    sync();

    bar?.querySelectorAll('[data-cc-bulk-action]').forEach((button) => {
        button.addEventListener('click', async () => {
            const ids = rowInputs().filter((input) => input.checked)
                .map((input) => input.value || input.closest('tr')?.dataset.rowKey || '');
            if (ids.length === 0) return;
            const { ccBulkAction: action, ccBulkLabel: label } = button.dataset;
            let confirmed = true;
            if (window.EdunexaUI?.confirm) {
                confirmed = await window.EdunexaUI.confirm({
                    heading: `${label} ${ids.length} selected item${ids.length === 1 ? '' : 's'}?`,
                    message: `This will apply “${label}” to the ${ids.length} selected row${ids.length === 1 ? '' : 's'}. This action can be reviewed before it is finalised.`,
                    action: label,
                    danger: /delete|remove/i.test(label),
                });
            }
            if (!confirmed) return;
            const proceed = scope.dispatchEvent(new CustomEvent('cc:bulk-action', {
                bubbles: true,
                cancelable: true,
                detail: { action, label, ids },
            }));
            if (proceed) {
                toast(`${label}: ${ids.length} selected item${ids.length === 1 ? '' : 's'} ready.`);
            }
        });
    });
});

/* ---- School branding: update the settings preview before saving ---- */
document.querySelectorAll('[data-branding-form]').forEach((form) => {
    const preview = form.closest('[data-settings-center]')?.querySelector('[data-branding-preview]');
    if (!preview) return;

    const sync = () => {
        ['primary', 'secondary'].forEach((name) => {
            const value = form.querySelector(`[data-branding-color="${name}"]`)?.value;
            if (!value) return;
            preview.style.setProperty(`--branding-preview-${name}`, value);
            preview.querySelector(`[data-branding-swatch="${name}"]`)?.style.setProperty('background-color', value);
        });
    };

    form.querySelectorAll('[data-branding-color]').forEach((input) => input.addEventListener('input', sync));
    sync();
});
