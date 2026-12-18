/** Shared public-site mobile navigation. */
export function initPublicNavigation() {
    document.querySelectorAll('[data-site-nav-toggle]').forEach((toggle) => {
        const header = toggle.closest('.site-header');
        const nav = header?.querySelector('#site-main-nav');
        if (!header || !nav) return;

        const setOpen = (open) => {
            header.classList.toggle('is-nav-open', open);
            nav.toggleAttribute('inert', !open);
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
        };

        setOpen(header.classList.contains('is-nav-open'));
        toggle.addEventListener('click', () => setOpen(!header.classList.contains('is-nav-open')));
        nav.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setOpen(false)));

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || !header.classList.contains('is-nav-open')) return;
            setOpen(false);
            toggle.focus();
        });

        window.matchMedia('(min-width: 901px)').addEventListener('change', (event) => {
            if (event.matches) setOpen(false);
        });
    });
}
