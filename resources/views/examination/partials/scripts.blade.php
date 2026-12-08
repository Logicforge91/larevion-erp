<script>
    (() => {
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'exam-toast is-visible';
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2800);
        };

        document.querySelectorAll('[data-exam-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.examToast)));
        document.querySelectorAll('[data-exam-print]').forEach((button) => button.addEventListener('click', () => window.print()));
        document.querySelectorAll('[data-download-report-card]').forEach((button) => button.addEventListener('click', () => { toast('Report card PDF prepared for download'); window.setTimeout(() => window.print(), 250); }));

        const gradeFor = (score) => {
            if (score >= 90) return 'A+';
            if (score >= 80) return 'A';
            if (score >= 70) return 'B';
            if (score >= 60) return 'C';
            if (score >= 50) return 'D';
            return 'F';
        };

        const updateMarkRow = (row) => {
            const inputs = [...row.querySelectorAll('[data-mark-input]')];
            let total = 0;
            let complete = true;
            inputs.forEach((input) => {
                const value = input.value.trim();
                const error = input.closest('.mark-input-wrap')?.querySelector('[data-mark-error]');
                input.classList.remove('is-invalid');
                if (error) error.textContent = '';
                if (value === '') { complete = false; return; }
                const score = Number(value);
                if (!Number.isFinite(score) || score < 0 || score > 100) {
                    input.classList.add('is-invalid');
                    if (error) error.textContent = '0–100';
                    complete = false;
                    return;
                }
                total += score;
            });
            const totalNode = row.querySelector('[data-mark-total]');
            const gradeNode = row.querySelector('[data-mark-grade]');
            if (totalNode) totalNode.textContent = complete ? String(total) : '—';
            if (gradeNode) gradeNode.textContent = complete ? gradeFor(total / inputs.length) : '—';
            return complete;
        };

        const markRows = [...document.querySelectorAll('[data-mark-row]')];
        markRows.forEach((row) => row.querySelectorAll('[data-mark-input]').forEach((input) => input.addEventListener('input', () => updateMarkRow(row))));
        markRows.forEach(updateMarkRow);
        document.querySelectorAll('[data-focus-invalid]').forEach((button) => button.addEventListener('click', () => {
            const invalid = document.querySelector('[data-mark-input].is-invalid') || [...document.querySelectorAll('[data-mark-input]')].find((input) => input.value.trim() === '');
            invalid?.focus();
        }));
        document.querySelectorAll('[data-save-marks]').forEach((button) => button.addEventListener('click', () => { markRows.forEach(updateMarkRow); toast('Marks draft saved'); }));
        document.querySelectorAll('[data-submit-marks]').forEach((button) => button.addEventListener('click', () => {
            const complete = markRows.every(updateMarkRow);
            toast(complete ? 'Marks submitted for verification' : 'Complete all marks before submitting');
        }));

        const filter = document.querySelector('[data-verification-filter]');
        filter?.addEventListener('change', () => document.querySelectorAll('[data-verification-row]').forEach((row) => { row.hidden = Boolean(filter.value && row.dataset.status !== filter.value); }));
        document.querySelectorAll('[data-verify-selected]').forEach((button) => button.addEventListener('click', () => toast('Selected marks moved to verified')));

        document.querySelectorAll('[data-publish-action]').forEach((button) => button.addEventListener('click', () => {
            const action = button.dataset.publishAction;
            const messages = { preview: 'Result preview opened', approval: 'Approval request sent to the principal', publish: 'Results published and notifications queued' };
            if (action === 'approval') document.querySelector('[data-publish-step="approval"]')?.classList.add('is-complete');
            if (action === 'publish') document.querySelector('[data-publish-step="publish"]')?.classList.add('is-complete');
            toast(messages[action] || 'Publishing workflow updated');
        }));
    })();
</script>
