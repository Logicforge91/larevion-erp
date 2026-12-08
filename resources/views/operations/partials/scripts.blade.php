<script>
    (() => {
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'operations-toast';
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2600);
        };

        document.querySelectorAll('[data-operations-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.operationsToast)));
        document.querySelector('[data-operations-print]')?.addEventListener('click', () => window.print());

        document.querySelector('[data-operations-form]')?.addEventListener('submit', (event) => {
            event.preventDefault();
            toast('Changes saved to the demo activity history');
        });

        const rows = [...document.querySelectorAll('[data-operations-row]')];
        const search = document.querySelector('[data-operations-search]');
        const status = document.querySelector('[data-operations-status]');
        const count = document.querySelector('[data-operations-count]');
        const footerCount = document.querySelector('[data-operations-footer-count]');
        const empty = document.querySelector('[data-operations-empty]');

        const filterRows = () => {
            const query = search?.value.toLowerCase().trim() || '';
            const selectedStatus = status?.value.toLowerCase().trim() || '';
            let visible = 0;
            rows.forEach((row) => {
                const matchesSearch = !query || row.dataset.search.includes(query);
                const matchesStatus = !selectedStatus || row.dataset.status.includes(selectedStatus);
                const isVisible = matchesSearch && matchesStatus;
                row.hidden = !isVisible;
                if (isVisible) visible += 1;
            });
            if (count) count.textContent = visible;
            if (footerCount) footerCount.textContent = visible;
            if (empty) empty.hidden = visible !== 0;
        };
        search?.addEventListener('input', filterRows);
        status?.addEventListener('change', filterRows);

        document.querySelectorAll('[data-operations-workflow]').forEach((button) => button.addEventListener('click', () => {
            const steps = [...document.querySelectorAll('[data-operations-stepper] .operations-step')];
            const current = steps.findIndex((step) => step.classList.contains('is-current'));
            if (current >= 0 && current < steps.length - 1) {
                steps[current].classList.remove('is-current');
                steps[current].classList.add('is-complete');
                steps[current + 1].classList.add('is-current');
                button.innerHTML = current + 2 === steps.length ? 'Complete workflow' : 'Continue to review <svg class="icon icon-sm"><use href="#icon-arrow"/></svg>';
                toast(`${steps[current + 1].querySelector('strong').textContent} step opened`);
            } else {
                toast('Workflow completed in the demo');
            }
        }));
    })();
</script>
