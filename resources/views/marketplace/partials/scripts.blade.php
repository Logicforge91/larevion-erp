<script>
    (() => {
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'marketplace-toast';
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2600);
        };
        document.querySelectorAll('[data-marketplace-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.marketplaceToast)));

        const body = document.body;
        const sidebar = document.querySelector('#marketplaceSidebar');
        const overlay = document.querySelector('#marketplaceOverlay');
        const open = document.querySelector('#marketplaceOpen');
        const close = document.querySelector('#marketplaceClose');
        const setOpen = (value) => { sidebar?.classList.toggle('is-open', value); overlay?.classList.toggle('is-visible', value); open?.setAttribute('aria-expanded', String(value)); };
        open?.addEventListener('click', () => setOpen(true)); close?.addEventListener('click', () => setOpen(false)); overlay?.addEventListener('click', () => setOpen(false));
        document.querySelector('#marketplaceTheme')?.addEventListener('click', () => { const dark = document.documentElement.dataset.theme !== 'dark'; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; localStorage.setItem('larevion-theme', dark ? 'dark' : 'light'); });
        const closeHeaderMenus = () => document.querySelectorAll('.header-menu.is-open').forEach((menu) => { menu.classList.remove('is-open'); menu.querySelector('[data-header-menu-toggle]')?.setAttribute('aria-expanded', 'false'); });
        document.querySelectorAll('[data-header-menu-toggle]').forEach((button) => button.addEventListener('click', (event) => { event.stopPropagation(); const menu = button.closest('.header-menu'); const open = menu.classList.toggle('is-open'); document.querySelectorAll('.header-menu.is-open').forEach((other) => { if (other !== menu) { other.classList.remove('is-open'); other.querySelector('[data-header-menu-toggle]')?.setAttribute('aria-expanded', 'false'); } }); button.setAttribute('aria-expanded', String(open)); }));
        document.querySelectorAll('[data-language]').forEach((button) => button.addEventListener('click', () => { const url = new URL(window.location.href); url.searchParams.set('lang', button.dataset.language); window.location.assign(url.toString()); }));
        document.addEventListener('click', (event) => { if (!event.target.closest('.header-menu')) closeHeaderMenus(); });

        const productRows = [...document.querySelectorAll('[data-marketplace-product]')];
        const productSearch = document.querySelector('[data-marketplace-filter-search]');
        const categoryChecks = [...document.querySelectorAll('[data-marketplace-category]')];
        const price = document.querySelector('[data-marketplace-price]');
        const count = document.querySelector('[data-marketplace-count]');
        const footerCount = document.querySelector('[data-marketplace-footer-count]');
        const empty = document.querySelector('[data-marketplace-empty]');
        const filterProducts = () => {
            const query = productSearch?.value.toLowerCase().trim() || '';
            const categories = categoryChecks.filter((input) => input.checked).map((input) => input.value);
            const maxPrice = Number(price?.value || 5000);
            let visible = 0;
            productRows.forEach((row) => {
                const show = (!query || row.dataset.search.includes(query)) && (!categories.length || categories.some((category) => row.dataset.category.includes(category))) && Number(row.dataset.price) <= maxPrice;
                row.hidden = !show;
                if (show) visible += 1;
            });
            if (count) count.textContent = visible;
            if (footerCount) footerCount.textContent = visible;
            if (empty) empty.hidden = visible !== 0;
        };
        productSearch?.addEventListener('input', filterProducts); categoryChecks.forEach((input) => input.addEventListener('change', filterProducts)); price?.addEventListener('input', filterProducts);
        document.querySelector('[data-marketplace-reset]')?.addEventListener('click', () => { if (productSearch) productSearch.value = ''; categoryChecks.forEach((input) => input.checked = false); if (price) price.value = 5000; filterProducts(); toast('Filters reset'); });
        const globalSearch = document.querySelector('[data-marketplace-search]'); globalSearch?.addEventListener('input', () => { if (productSearch) productSearch.value = globalSearch.value; filterProducts(); }); const sort = document.querySelector('[data-marketplace-sort]'); sort?.addEventListener('change', (event) => { const grid = productRows[0]?.parentElement; const highToLow = event.target.value.includes('high'); const byPrice = event.target.value.includes('Price'); const sorted = [...productRows].sort((a, b) => { if (byPrice) return (Number(a.dataset.price) - Number(b.dataset.price)) * (highToLow ? -1 : 1); return (a.querySelector('h3')?.textContent || '').localeCompare(b.querySelector('h3')?.textContent || ''); }); sorted.forEach((row) => grid?.appendChild(row)); filterProducts(); toast(`${event.target.value} selected`); });

        document.querySelectorAll('[data-marketplace-quantity]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.marketplaceQuantity === 'increase' ? 'Quantity increased' : 'Quantity decreased')));
        document.querySelectorAll('.marketplace-quantity button').forEach((button) => button.addEventListener('click', () => { if (!button.dataset.marketplaceQuantity) toast('Quantity updated'); }));
        document.querySelectorAll('[data-marketplace-form]').forEach((form) => form.addEventListener('submit', (event) => { event.preventDefault(); toast(form.classList.contains('marketplace-checkout-layout') ? 'Order placed successfully' : 'Your request was submitted'); }));

        const orderSearch = document.querySelector('[data-marketplace-order-search]');
        orderSearch?.addEventListener('input', () => { const query = orderSearch.value.toLowerCase().trim(); document.querySelectorAll('[data-marketplace-order]').forEach((row) => row.hidden = Boolean(query) && !row.dataset.search.includes(query)); });
        document.addEventListener('keydown', (event) => { if (event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) { event.preventDefault(); document.querySelector('[data-marketplace-search], [data-marketplace-filter-search]')?.focus(); } if (event.key === 'Escape') { setOpen(false); closeHeaderMenus(); } });
    })();
</script>
