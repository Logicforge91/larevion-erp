import { debounce } from './api-client.js';

export { debounce };

export function initSharedHeaderMenus() {
    const closeHeaderMenus = () => {
        document.querySelectorAll('.header-menu.is-open').forEach((menu) => {
            menu.classList.remove('is-open');
            menu.querySelector('[data-header-menu-toggle]')?.setAttribute('aria-expanded', 'false');
        });
    };

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const toggle = event.target.closest('[data-header-menu-toggle]');
        if (toggle) {
            event.stopPropagation();
            const menu = toggle.closest('.header-menu');
            if (!menu) {
                return;
            }

            const willOpen = !menu.classList.contains('is-open');
            closeHeaderMenus();
            menu.classList.toggle('is-open', willOpen);
            toggle.setAttribute('aria-expanded', String(willOpen));
            return;
        }

        const languageButton = event.target.closest('[data-language]');
        if (languageButton instanceof HTMLElement) {
            const url = new URL(window.location.href);
            url.searchParams.set('lang', languageButton.dataset.language || '');
            window.location.assign(url.toString());
            return;
        }

        if (!event.target.closest('.header-menu')) {
            closeHeaderMenus();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeHeaderMenus();
        }
    });
}
