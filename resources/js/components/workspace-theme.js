const root = document.documentElement;
const controls = [...document.querySelectorAll('[data-theme-toggle]')];

function synchronizeTheme() {
    const dark = root.dataset.theme === 'dark';
    root.dataset.bsTheme = dark ? 'dark' : 'light';
    controls.forEach((control) => {
        control.setAttribute('aria-pressed', String(dark));
        const icon = control.querySelector('[data-theme-icon]');
        if (icon) icon.textContent = dark ? '☀' : '☾';
    });
}

synchronizeTheme();
new MutationObserver(synchronizeTheme).observe(root, { attributeFilter: ['data-theme'] });

controls.forEach((control) => {
    control.addEventListener('click', () => {
        const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        root.dataset.theme = theme;
        try {
            localStorage.setItem('larevion-theme', theme);
        } catch {
            // Theme switching still works when browser storage is unavailable.
        }
    });
});
