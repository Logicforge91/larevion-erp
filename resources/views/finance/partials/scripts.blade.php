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
        const applyFilters = () => {
            const term = search?.value.trim().toLowerCase() || '';
            const className = classFilter?.value || '';
            const status = statusFilter?.value || '';
            rows.forEach((row) => {
                row.hidden = Boolean((term && !row.dataset.search?.includes(term)) || (className && row.dataset.class !== className) || (status && row.dataset.status !== status));
            });
        };
        search?.addEventListener('input', applyFilters);
        classFilter?.addEventListener('change', applyFilters);
        statusFilter?.addEventListener('change', applyFilters);
    })();
</script>
