import '../css/edunexa.css';

/* EduNexa shell behaviour: sidebar, menus, search shortcut, KPI counters. */

const root = document.documentElement;

const debounce = (fn, delay) => {
    let timer;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
};

document.addEventListener('DOMContentLoaded', () => {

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

const mobileToggle = document.querySelector('[data-ex-mobile-toggle]');
const sidebar = document.querySelector('.ex-sidebar');

const syncMobileSidebar = () => {
    const mobile = window.innerWidth <= 1024;
    const open = document.body.classList.contains('ex-mobile-open');
    // An off-canvas sidebar is still in the tab order / accessibility tree
    // unless made inert while closed on small screens.
    sidebar?.toggleAttribute('inert', mobile && !open);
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
    // Keyboard navigation inside the open panel (APG menu-button pattern):
    // arrows/Home/End move between items, Escape closes and refocuses.
    panel.addEventListener('keydown', (event) => {
        const items = [...panel.querySelectorAll('a[href], button:not([disabled])')];
        if (items.length === 0) return;
        const index = items.indexOf(document.activeElement);
        if (event.key === 'Escape') {
            event.stopPropagation();
            panel.setAttribute('hidden', '');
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
        if (event.key !== 'ArrowDown' || !panel.hasAttribute('hidden')) return;
        event.preventDefault();
        closeMenus(menu);
        panel.removeAttribute('hidden');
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

/* Auth module: password visibility toggle + submit loading state. */
document.querySelectorAll('[data-en-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = button.closest('.en-input-wrap')?.querySelector('input');
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        button.setAttribute('aria-pressed', String(show));
        button.querySelector('use')?.setAttribute('href', show ? '#icon-eye-off' : '#icon-eye');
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

/* Move focus to the first error summary so keyboard/screen-reader users
   land on what went wrong instead of reading the whole form again. */
const authAlert = document.querySelector('.en-alert[role="alert"]');
if (authAlert) {
    authAlert.setAttribute('tabindex', '-1');
    authAlert.focus();
}

/* Caps-lock warning on every password field. */
document.querySelectorAll('input[type="password"]').forEach((input) => {
    const hint = document.createElement('small');
    hint.className = 'en-caps-hint';
    hint.hidden = true;
    hint.textContent = 'Caps Lock is on';
    (input.closest('.en-field') ?? input).append(hint);

    const updateCapsLock = (event) => {
        hint.hidden = !event.getModifierState?.('CapsLock');
    };
    input.addEventListener('keydown', updateCapsLock);
    input.addEventListener('keyup', updateCapsLock);
    input.addEventListener('blur', () => { hint.hidden = true; });
});

/* Six-box OTP entry: digits advance automatically, paste fills all boxes,
   and the form submits as soon as the sixth digit lands. The single
   hidden #code input stays the submitted value (no-JS fallback). */
const otpBoxes = document.querySelectorAll('[data-en-otp-boxes] .en-otp-box');
const otpTarget = document.querySelector('#code');

if (otpBoxes.length && otpTarget) {
    const syncOtp = () => {
        otpTarget.value = [...otpBoxes].map((box) => box.value).join('');
    };
    otpBoxes.forEach((box, index) => {
        box.addEventListener('input', () => {
            box.value = box.value.replace(/\D/g, '').slice(-1);
            syncOtp();
            if (box.value && otpBoxes[index + 1]) {
                otpBoxes[index + 1].focus();
            }
            if (otpTarget.value.length === otpBoxes.length) {
                box.closest('form')?.requestSubmit();
            }
        });
        box.addEventListener('keydown', (event) => {
            if (event.key === 'Backspace' && !box.value && otpBoxes[index - 1]) {
                otpBoxes[index - 1].focus();
            }
            if (event.key === 'ArrowLeft' && otpBoxes[index - 1]) {
                otpBoxes[index - 1].focus();
            }
            if (event.key === 'ArrowRight' && otpBoxes[index + 1]) {
                otpBoxes[index + 1].focus();
            }
        });
        box.addEventListener('paste', (event) => {
            const digits = (event.clipboardData?.getData('text') ?? '').replace(/\D/g, '').slice(0, otpBoxes.length);
            if (!digits) {
                return;
            }
            event.preventDefault();
            otpBoxes.forEach((item, itemIndex) => {
                item.value = digits[itemIndex] ?? '';
            });
            syncOtp();
            otpBoxes[Math.min(digits.length, otpBoxes.length - 1)]?.focus();
            if (digits.length === otpBoxes.length) {
                box.closest('form')?.requestSubmit();
            }
        });
    });
}

/* Tabbed registration (school register): one fieldset panel at a time,
   with the server-rendered active panel restored after validation errors. */
const regTabs = document.querySelectorAll('[data-en-reg-tab]');
const regForm = document.querySelector('form[data-en-reg-active]');

if (regTabs.length && regForm) {
    const regPanels = {
        school: document.querySelector('#reg-panel-school'),
        owner: document.querySelector('#reg-panel-owner'),
        documents: document.querySelector('#reg-panel-documents'),
    };

    const activateRegTab = (key, focusTab = false) => {
        if (!regPanels[key]) {
            return;
        }
        regTabs.forEach((tab) => {
            const selected = tab.dataset.enRegTab === key;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            if (selected && focusTab) {
                tab.focus();
            }
        });
        Object.entries(regPanels).forEach(([panelKey, panel]) => {
            if (panel) {
                panel.hidden = panelKey !== key;
            }
        });
    };

    const errorPanel = regForm.querySelector('.en-tab-panel [aria-invalid="true"], .en-tab-panel .en-field__error');
    activateRegTab(errorPanel?.closest('.en-tab-panel')?.id.replace('reg-panel-', '') ?? regForm.dataset.enRegActive ?? 'school');

    regTabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activateRegTab(tab.dataset.enRegTab));
        tab.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
                return;
            }
            event.preventDefault();
            const offset = event.key === 'ArrowRight' ? 1 : -1;
            const next = regTabs[(index + offset + regTabs.length) % regTabs.length];
            activateRegTab(next.dataset.enRegTab, true);
        });
    });

    regForm.querySelectorAll('[data-en-reg-goto]').forEach((button) => {
        button.addEventListener('click', () => {
            activateRegTab(button.dataset.enRegGoto);
            regForm.querySelector('[role="tab"][aria-selected="true"]')?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        });
    });
}

/* Tabbed sign-in: step 1 chooses the workspace, step 2 signs in. The
   server renders the active tab (sign-in step when errors are present);
   without JS both steps simply stack in one form. */
const loginTabs = document.querySelectorAll('[data-en-login-tab]');
const loginPanels = {
    workspace: document.querySelector('#login-panel-workspace'),
    signin: document.querySelector('#auth-form'),
};

if (loginTabs.length && loginPanels.workspace && loginPanels.signin) {
    const activateLoginTab = (key, focusTab = false) => {
        if (!loginPanels[key]) {
            return;
        }
        loginTabs.forEach((tab) => {
            const selected = tab.dataset.enLoginTab === key;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            if (selected && focusTab) {
                tab.focus();
            }
        });
        Object.entries(loginPanels).forEach(([panelKey, panel]) => {
            if (panel) {
                panel.hidden = panelKey !== key;
            }
        });
        if (key === 'signin') {
            document.querySelector('#login')?.focus({ preventScroll: true });
        }
    };

    loginTabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activateLoginTab(tab.dataset.enLoginTab));
        tab.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
                return;
            }
            event.preventDefault();
            const offset = event.key === 'ArrowRight' ? 1 : -1;
            const next = loginTabs[(index + offset + loginTabs.length) % loginTabs.length];
            activateLoginTab(next.dataset.enLoginTab, true);
        });
    });

    document.querySelectorAll('[data-en-login-goto]').forEach((button) => {
        button.addEventListener('click', () => activateLoginTab(button.dataset.enLoginGoto));
    });
}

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
    });
}

/* Sidebar filter mirrors the topbar search; typing in either filters both. */
const navFilterInput = document.querySelector('[data-ex-nav-filter]');
if (navFilterInput) {
    navFilterInput.addEventListener('input', () => {
        if (searchInput && searchInput.value !== navFilterInput.value) {
            searchInput.value = navFilterInput.value;
            searchInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });
    searchInput?.addEventListener('input', () => {
        if (navFilterInput.value !== searchInput.value) {
            navFilterInput.value = searchInput.value;
        }
    });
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
        const search = document.querySelector('[data-ex-search]') ?? document.querySelector('[data-ex-nav-filter]');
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
const openShortcuts = () => {
    if (shortcutsPanel) {
        shortcutsPanel.removeAttribute('hidden');
        shortcutsPanel.querySelector('[data-cc-shortcuts-close]')?.focus();
    }
};
const closeShortcuts = (restoreFocus = false) => {
    if (shortcutsPanel) {
        shortcutsPanel.setAttribute('hidden', '');
        if (restoreFocus) document.body.focus();
    }
};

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
    const link = event.target.closest('[data-ex-nav-link], .ex-ws-option');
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

/* ---- Command palette: harvests the already permission-filtered nav ---- */
const palette = document.querySelector('[data-cc-palette]');
const paletteInput = palette?.querySelector('[data-cc-palette-input]');
const paletteList = palette?.querySelector('[data-cc-palette-list]');
let paletteItems = [];
let paletteActive = 0;
let palettePreviousFocus = null;

const paletteGroupFor = (link) => {
    const section = link.closest('.ex-nav__section');
    return section?.querySelector('.ex-nav__label')?.textContent?.trim() || 'Workspace';
};

const collectPaletteItems = () => {
    const items = [];
    const seen = new Set();
    const push = (label, href, group) => {
        const clean = (label || '').trim().replace(/\s+/g, ' ');
        if (!clean || !href || href === '#' || seen.has(href)) return;
        seen.add(href);
        items.push({ label: clean, href, group });
    };

    document.querySelectorAll('.ex-ws-option[href]').forEach((link) => {
        push(link.textContent, link.getAttribute('href'), 'Workspaces');
    });
    document.querySelectorAll('[data-ex-nav-link][href]').forEach((link) => {
        push(link.textContent, link.getAttribute('href'), paletteGroupFor(link));
    });
    document.querySelectorAll('[data-ex-menu-panel]').forEach((panel) => {
        if (!/quick (create|actions)|quick actions|^add |^create /i.test(panel.querySelector('.ex-menu-panel__head')?.textContent || '')) return;
        panel.querySelectorAll('a[href]').forEach((link) => {
            push(link.textContent, link.getAttribute('href'), 'Quick actions');
        });
    });

    return items;
};

const renderPalette = (query) => {
    if (!paletteList) return;
    const needle = query.trim().toLowerCase();
    const recents = readRecents();
    const recentHrefs = new Set(recents.map((item) => item.href));
    const matches = needle
        ? paletteItems.filter((item) => item.label.toLowerCase().includes(needle))
        : [];

    const groups = [];
    if (!needle && recents.length > 0) {
        groups.push({ label: 'Recently used', items: recents.filter((item) => paletteItems.some((candidate) => candidate.href === item.href)) });
    }
    const source = needle ? matches : paletteItems;
    source.forEach((item) => {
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
            entry.dataset.index = String(index);
            const copy = document.createElement('span');
            const title = document.createElement('strong');
            title.textContent = item.label;
            copy.append(title);
            if (item.group && item.group !== group.label) {
                const meta = document.createElement('small');
                meta.textContent = item.group;
                copy.append(meta);
            }
            entry.append(copy);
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
        empty.textContent = 'No matching modules or actions.';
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
    recordRecent(label, entry.dataset.href);
    window.location.href = entry.dataset.href;
};

function openCommandPalette() {
    if (!palette || !paletteInput) return;
    paletteItems = collectPaletteItems();
    paletteActive = 0;
    palettePreviousFocus = document.activeElement;
    palette.hidden = false;
    paletteInput.value = '';
    renderPalette('');
    setPaletteActive(0, false);
    paletteInput.focus();
}

const closeCommandPalette = () => {
    if (!palette || palette.hidden) return;
    palette.hidden = true;
    palettePreviousFocus?.focus?.();
};

palette?.querySelector('[data-cc-palette-close]')?.addEventListener('click', closeCommandPalette);
paletteInput?.addEventListener('input', () => {
    paletteActive = 0;
    renderPalette(paletteInput.value);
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
    if (backdrop) backdrop.hidden = false;
    requestAnimationFrame(() => drawer.classList.add('is-open'));
    drawer.querySelector('[data-cc-drawer-close]')?.focus();
};

const closeDrawer = (drawer) => {
    if (!drawer || drawer.hidden) return;
    drawer.classList.remove('is-open');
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

