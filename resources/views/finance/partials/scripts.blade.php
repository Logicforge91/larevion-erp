<script>
    (() => {
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'finance-toast is-visible';
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2800);
        };

        document.querySelectorAll('[data-finance-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.financeToast)));
        document.querySelectorAll('[data-finance-print]').forEach((button) => button.addEventListener('click', () => window.print()));
        document.querySelectorAll('[data-finance-download]').forEach((button) => button.addEventListener('click', () => { toast('Receipt PDF prepared for download'); window.setTimeout(() => window.print(), 250); }));

        const search = document.querySelector('[data-finance-search]');
        const classFilter = document.querySelector('[data-finance-class-filter]');
        const statusFilter = document.querySelector('[data-finance-status-filter]');
        const rows = [...document.querySelectorAll('[data-finance-row]')];
        const visibleCount = document.querySelector('[data-finance-visible-count]');
        const footerCount = document.querySelector('[data-finance-footer-count]');
        const applyFilters = () => {
            const term = search?.value.trim().toLowerCase() || '';
            const className = classFilter?.value.trim().toLowerCase() || '';
            const status = statusFilter?.value.trim().toLowerCase() || '';
            let visible = 0;
            rows.forEach((row) => {
                const show = (!term || row.dataset.search?.includes(term)) && (!className || row.dataset.class?.trim().toLowerCase() === className) && (!status || row.dataset.status?.trim().toLowerCase() === status);
                row.hidden = !show;
                if (show) visible += 1;
            });
            if (visibleCount) visibleCount.textContent = visible;
            if (footerCount) footerCount.textContent = visible;
        };
        search?.addEventListener('input', applyFilters);
        classFilter?.addEventListener('change', applyFilters);
        statusFilter?.addEventListener('change', applyFilters);
    })();
</script>
