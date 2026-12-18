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

    const showMessage = (message) => {
        resultsRoot.replaceChildren();
        const empty = document.createElement('div');
        empty.className = 'ex-global-search__empty';
        empty.textContent = message;
        resultsRoot.append(empty);
        resultsRoot.hidden = false;
        searchInput.setAttribute('aria-expanded', 'true');
    };

    const render = (results) => {
        resultsRoot.replaceChildren();
        if (!results.length) {
            showMessage('No matching records found.');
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
        controller = new AbortController();
        searchInput.setAttribute('aria-busy', 'true');
        showMessage('Searching…');
        try {
            const url = new URL(searchInput.dataset.globalSearchUrl, window.location.origin);
            url.searchParams.set('q', query);
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal });
            if (!response.ok) throw new Error('Search request failed');
            const payload = await response.json();
            render(Array.isArray(payload.data) ? payload.data : []);
        } catch (error) {
            if (error.name !== 'AbortError') showMessage('Search is temporarily unavailable.');
        } finally {
            searchInput.removeAttribute('aria-busy');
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
