const root = document.documentElement;
const controls = [...document.querySelectorAll('[data-theme-toggle]')];
const modeControls = [...document.querySelectorAll('[data-theme-mode]')].filter((control) => control !== root);
const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
const themeModes = ['system', 'light', 'dark'];

function resolvedTheme(mode) {
    return mode === 'system' ? (mediaQuery.matches ? 'dark' : 'light') : mode;
}

function persistThemeMode(mode) {
    try {
        localStorage.setItem('edunexa-theme', mode);
    } catch {
        // Theme switching still works when browser storage is unavailable.
    }
}

function synchronizeTheme() {
    const dark = root.dataset.theme === 'dark';
    const mode = themeModes.includes(root.dataset.themeMode) ? root.dataset.themeMode : (dark ? 'dark' : 'light');
    root.dataset.bsTheme = dark ? 'dark' : 'light';
    const themeColor = document.querySelector('meta[name="theme-color"]');
    if (themeColor) {
        themeColor.content = dark
            ? '#0a1622'
            : getComputedStyle(root).getPropertyValue('--school-primary').trim() || '#174B80';
    }
    controls.forEach((control) => {
        control.setAttribute('aria-pressed', String(dark));
        control.setAttribute('aria-label', `Switch to ${dark ? 'light' : 'dark'} theme`);
        const icon = control.querySelector('[data-theme-icon]');
        if (icon) icon.textContent = dark ? '☀' : '☾';
    });
    modeControls.forEach((control) => {
        control.setAttribute('aria-pressed', String(control.dataset.themeMode === mode));
    });
}

synchronizeTheme();
new MutationObserver(synchronizeTheme).observe(root, { attributeFilter: ['data-theme'] });

function setThemeMode(mode) {
    if (!themeModes.includes(mode)) return;

    root.dataset.themeMode = mode;
    root.dataset.theme = resolvedTheme(mode);
    persistThemeMode(mode);
}

controls.forEach((control) => {
    control.addEventListener('click', () => {
        setThemeMode(root.dataset.theme === 'dark' ? 'light' : 'dark');
    });
});

modeControls.forEach((control) => {
    control.addEventListener('click', () => setThemeMode(control.dataset.themeMode));
});

mediaQuery.addEventListener?.('change', () => {
    if (root.dataset.themeMode === 'system') root.dataset.theme = resolvedTheme('system');
});
