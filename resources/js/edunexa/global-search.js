const debounce = (fn, delay) => {
    let timer;
    return (...args) => {
        clearTimeout(timer);
        timer = window.setTimeout(() => fn(...args), delay);
    };
};

/** Tenant-safe record search shared by the workspace and platform headers. */
export function initGlobalSearch() {
    const searchInput = document.querySelector('[data-global-search-input]');
    const resultsRoot = document.querySelector('[data-global-search-results]');
    if (!searchInput || !resultsRoot) return;

    let controller;

    const close = () => {
        resultsRoot.hidden = true;
        searchInput.setAttribute('aria-expanded', 'false');
        searchInput.removeAttribute('aria-busy');
        searchInput.removeAttribute('aria-activedescendant');
    };

    const createStateIcon = (iconName, className) => {
        const icon = document.createElement('span');
        icon.className = className;
        icon.setAttribute('aria-hidden', 'true');
        icon.innerHTML = `<svg class="icon"><use href="#icon-${iconName}"></use></svg>`;
        return icon;
    };

    const showMessage = (kind, title, message, onRetry = null) => {
        resultsRoot.replaceChildren();
        const state = document.createElement('div');
        state.dataset.uiState = kind;

        if (kind === 'loading') {
            state.className = 'ui-state ui-state--loading ui-loading-state';
            state.setAttribute('role', 'status');
            state.setAttribute('aria-live', 'polite');
            state.setAttribute('aria-busy', 'true');
            state.setAttribute('aria-label', title);
            const srOnly = document.createElement('span');
            srOnly.className = 'sr-only';
            srOnly.textContent = `${title}…`;
            const copy = document.createElement('p');
            copy.className = 'ui-loading-state__message';
            copy.textContent = message;
            state.append(srOnly, copy);
            [92, 70].forEach((width, index) => {
                const skeleton = document.createElement('span');
                skeleton.className = 'ui-skeleton';
                skeleton.style.height = index === 0 ? '18px' : '14px';
                skeleton.style.width = `${width}%`;
                skeleton.setAttribute('aria-hidden', 'true');
                state.append(skeleton);
            });
        } else if (kind === 'error') {
            state.className = 'ui-state ui-state--error ui-error-state';
            state.setAttribute('role', 'alert');
            state.setAttribute('aria-live', 'assertive');
            state.append(createStateIcon('alert-circle', 'ui-error-state__icon'));
            const heading = document.createElement('strong');
            heading.textContent = title;
            const copy = document.createElement('p');
            copy.textContent = message;
            state.append(heading, copy);
            if (onRetry) {
                const retry = document.createElement('button');
                retry.className = 'ui-button ui-button--outline ui-button--sm';
                retry.type = 'button';
                retry.textContent = 'Try again';
                retry.dataset.uiRetry = '';
                retry.dataset.uiRetryMode = 'event';
                retry.dataset.uiRetryTarget = 'global-search';
                retry.addEventListener('click', onRetry, { once: true });
                state.append(retry);
            }
        } else {
            state.className = 'ui-state ui-state--empty ui-empty-state';
            state.setAttribute('role', 'status');
            state.setAttribute('aria-live', 'polite');
            state.append(createStateIcon('search', 'ui-empty-state__icon'));
            const heading = document.createElement('strong');
            heading.textContent = title;
            const copy = document.createElement('p');
            copy.textContent = message;
            state.append(heading, copy);
        }

        resultsRoot.append(state);
        resultsRoot.hidden = false;
        searchInput.setAttribute('aria-expanded', 'true');
    };

    const render = (results) => {
        resultsRoot.replaceChildren();
        if (!results.length) {
            showMessage('empty', 'No matching records', 'Try a different name, module, or school.');
            return;
        }

        results.forEach((result) => {
            const link = document.createElement('a');
            link.className = 'ex-global-search__result';
            link.href = result.href;
            link.setAttribute('role', 'option');
            link.tabIndex = -1;

            const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            icon.classList.add('icon');
            icon.setAttribute('aria-hidden', 'true');
            const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
            use.setAttribute('href', `#icon-${result.icon || 'search'}`);
            icon.append(use);

            const copy = document.createElement('span');
            copy.className = 'ex-global-search__copy';
            const title = document.createElement('strong');
            title.textContent = result.title || 'Untitled result';
            const subtitle = document.createElement('small');
            subtitle.textContent = `${result.type || 'Record'} · ${result.subtitle || ''}`;
            copy.append(title, subtitle);
            link.append(icon, copy);
            link.addEventListener('keydown', (event) => {
                const options = [...resultsRoot.querySelectorAll('[role="option"]')];
                const index = options.indexOf(link);
                if (event.key === 'Escape') {
                    event.preventDefault();
                    close();
                    searchInput.focus();
                } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    const offset = event.key === 'ArrowDown' ? 1 : -1;
                    options[(index + offset + options.length) % options.length]?.focus();
                }
            });
            resultsRoot.append(link);
        });

        resultsRoot.hidden = false;
        searchInput.setAttribute('aria-expanded', 'true');
    };

    const fetchResults = debounce(async () => {
        const query = searchInput.value.trim();
        if (query.length < 2) {
            close();
            return;
        }

        controller?.abort();
        const requestController = new AbortController();
        controller = requestController;
        searchInput.setAttribute('aria-busy', 'true');
        showMessage('loading', 'Searching', 'Searching workspace records…');
        try {
            const url = new URL(searchInput.dataset.globalSearchUrl, window.location.origin);
            url.searchParams.set('q', query);
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: requestController.signal });
            if (!response.ok) throw new Error('Search request failed');
            const payload = await response.json();
            render(Array.isArray(payload.data) ? payload.data : []);
        } catch (error) {
            if (error.name !== 'AbortError') {
                showMessage('error', 'Search is temporarily unavailable', 'Check your connection and try again.', () => fetchResults());
            }
        } finally {
            if (controller === requestController) searchInput.removeAttribute('aria-busy');
        }
    }, 220);

    searchInput.addEventListener('input', fetchResults);
    searchInput.addEventListener('keydown', (event) => {
        const options = [...resultsRoot.querySelectorAll('[role="option"]')];
        if (event.key === 'Escape') {
            close();
        } else if (event.key === 'ArrowDown' && options.length > 0) {
            event.preventDefault();
            options[0].focus();
        }
    });
    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-global-search]')) close();
    });
}
