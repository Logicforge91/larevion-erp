<script>
    (() => {
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'attendance-toast is-visible';
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2800);
        };
        const rows = [...document.querySelectorAll('[data-attendance-row]')];
        const workflowStatus = document.querySelector('[data-workflow-status]');
        const approvalBadge = document.querySelector('[data-approval-badge]');
        const lastSaved = document.querySelector('[data-last-saved]');
        const saveButton = document.querySelector('[data-save-attendance]');
        const submitButton = document.querySelector('[data-submit-attendance]');
        const approveButton = document.querySelector('[data-approve-attendance]');

        const updateSummary = () => {
            ['Present', 'Absent', 'Leave'].forEach((status) => {
                const count = rows.filter((row) => row.dataset.status === status).length;
                const node = document.querySelector(`[data-summary-count="${status}"]`);
                if (node) node.textContent = count;
            });
        };
        const setStatus = (row, status) => {
            row.dataset.status = status;
            row.querySelectorAll('[data-attendance-status]').forEach((button) => {
                const active = button.dataset.attendanceStatus === status;
                button.classList.toggle('is-active', active);
                button.classList.toggle(`is-${button.dataset.attendanceStatus}`, active);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            updateSummary();
        };
        rows.forEach((row) => row.querySelectorAll('[data-attendance-status]').forEach((button) => button.addEventListener('click', () => setStatus(row, button.dataset.attendanceStatus))));
        document.querySelector('[data-mark-all-present]')?.addEventListener('click', () => { rows.forEach((row) => setStatus(row, 'Present')); toast('All students marked present'); });

        const setWorkflow = (status) => {
            if (workflowStatus) workflowStatus.textContent = status;
            if (approvalBadge) approvalBadge.textContent = status;
            document.querySelectorAll('[data-workflow-step]').forEach((step) => {
                const order = { Draft: 1, Submitted: 2, Approved: 3 };
                const stepOrder = { draft: 1, submitted: 2, approved: 3 }[step.dataset.workflowStep];
                step.classList.toggle('is-complete', stepOrder < order[status]);
                step.classList.toggle('is-current', stepOrder === order[status]);
            });
            if (status === 'Submitted') { if (submitButton) submitButton.hidden = true; if (approveButton) approveButton.hidden = false; }
            if (status === 'Approved') { if (approveButton) approveButton.hidden = true; }
            if (lastSaved) lastSaved.textContent = `Today, ${new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })} by {{ addslashes(auth()->user()?->name ?: 'authorized user') }}`;
        };
        saveButton?.addEventListener('click', () => { setWorkflow('Draft'); toast('Attendance draft saved'); });
        submitButton?.addEventListener('click', () => { setWorkflow('Submitted'); toast('Attendance submitted for approval'); });
        approveButton?.addEventListener('click', () => { setWorkflow('Approved'); toast('Attendance approved'); });

        document.querySelectorAll('[data-attendance-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.attendanceToast)));

        const search = document.querySelector('[data-attendance-search]');
        const filters = [...document.querySelectorAll('[data-attendance-filter]')];
        const screenRows = [...document.querySelectorAll('[data-attendance-screen-row]')];
        const visibleCount = document.querySelector('[data-attendance-visible-count]');
        const empty = document.querySelector('[data-attendance-empty]');
        const applyScreenFilters = () => {
            if (!screenRows.length) return;
            const query = (search?.value || '').trim().toLowerCase();
            let visible = 0;
            screenRows.forEach((row) => {
                const matchesSearch = !query || (row.dataset.search || '').includes(query);
                const matchesFilters = filters.every((filter) => !filter.value || row.dataset[filter.dataset.attendanceFilter] === filter.value.toLowerCase());
                const show = matchesSearch && matchesFilters;
                row.hidden = !show;
                if (show) visible += 1;
            });
            if (visibleCount) visibleCount.textContent = visible;
            if (empty) empty.hidden = visible !== 0;
        };
        search?.addEventListener('input', applyScreenFilters);
        filters.forEach((filter) => filter.addEventListener('change', applyScreenFilters));

        document.querySelectorAll('[data-copy-summary]').forEach((button) => button.addEventListener('click', async () => {
            const summary = `${document.querySelector('[data-total-count]')?.textContent || 0} students · ${['Present', 'Absent', 'Leave'].map((status) => `${document.querySelector(`[data-summary-count="${status}"]`)?.textContent || 0} ${status.toLowerCase()}`).join(' · ')}`;
            try { await navigator.clipboard.writeText(summary); } catch (error) { /* Clipboard access is optional. */ }
            toast('Attendance summary copied');
        }));
    })();
</script>
