import { debounce, initSharedHeaderMenus } from './shared-header.js';

(() => {
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

        initSharedHeaderMenus();

        const rows = [...document.querySelectorAll('[data-vendor-row]')]; const search = document.querySelector('[data-vendor-search]'); const status = document.querySelector('[data-vendor-status]'); const count = document.querySelector('[data-vendor-count]'); const footer = document.querySelector('[data-vendor-footer-count]'); const empty = document.querySelector('[data-vendor-empty]');
        const filterRows = () => { const query = search?.value.toLowerCase().trim() || ''; const selected = status?.value.toLowerCase().trim() || ''; let visible = 0; rows.forEach((row) => { const show = (!query || row.dataset.search.includes(query)) && (!selected || row.dataset.status.includes(selected)); row.hidden = !show; if (show) visible += 1; }); if (count) count.textContent = visible; if (footer) footer.textContent = visible; if (empty) empty.hidden = visible !== 0; };
        search?.addEventListener('input', debounce(filterRows)); status?.addEventListener('change', filterRows); document.querySelector('[data-vendor-reset]')?.addEventListener('click', () => { if (search) search.value = ''; if (status) status.value = ''; filterRows(); toast('Filters reset'); });
        document.addEventListener('keydown', (event) => { if (event.key === '/') { const target = document.activeElement; if (!['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) { event.preventDefault(); document.querySelector('.vendor-search input, .search-box input')?.focus(); } } });
    })();
