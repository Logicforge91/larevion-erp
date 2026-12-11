@php($rdDetails = $details ?? [])
@if (session('status'))
    <div class="rd-flash" role="status">{{ session('status') }}</div>
@endif
<dialog class="rd-dialog" id="rd-detail-dialog" aria-labelledby="rd-detail-title">
    <div class="rd-dialog__panel">
        <div class="rd-dialog__head">
            <div>
                <span class="rd-dialog__eyebrow" data-rd-detail-eyebrow>Details</span>
                <h2 id="rd-detail-title" data-rd-detail-title>Record details</h2>
            </div>
            <button type="button" class="rd-dialog__close" data-rd-close aria-label="Close details"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
        </div>
        <dl class="rd-detail-rows" data-rd-detail-rows></dl>
        <div class="rd-dialog__actions">
            <button type="button" class="portal-outline-button" data-rd-close>Close</button>
        </div>
    </div>
</dialog>
<script type="application/json" id="rd-detail-data">@json($rdDetails)</script>
<script>
    (() => {
        if (window.__rdDashboardInit) return;
        window.__rdDashboardInit = true;

        const detailsData = (() => {
            try { return JSON.parse(document.getElementById('rd-detail-data')?.textContent || '{}'); }
            catch { return {}; }
        })();
        const detailDialog = document.getElementById('rd-detail-dialog');
        const openDialog = (dialog) => {
            if (!dialog) return;
            if (typeof dialog.showModal === 'function' && !dialog.open) dialog.showModal();
            else if (!dialog.open) dialog.setAttribute('open', '');
        };
        const closeDialog = (dialog) => { if (dialog?.open) dialog.close(); dialog?.removeAttribute('open'); };

        const openDetail = (id) => {
            const detail = detailsData[id];
            if (!detail || !detailDialog) return;
            detailDialog.querySelector('[data-rd-detail-eyebrow]').textContent = detail.eyebrow || 'Details';
            detailDialog.querySelector('[data-rd-detail-title]').textContent = detail.title || 'Record details';
            const rows = detailDialog.querySelector('[data-rd-detail-rows]');
            rows.replaceChildren(...(detail.rows || []).map((row) => {
                const wrap = document.createElement('div');
                const dt = document.createElement('dt');
                const dd = document.createElement('dd');
                dt.textContent = row.label;
                dd.textContent = row.value;
                wrap.append(dt, dd);
                return wrap;
            }));
            openDialog(detailDialog);
            detailDialog.querySelector('[data-rd-close]')?.focus();
        };

        document.querySelectorAll('[data-rd-detail]').forEach((button) => {
            button.addEventListener('click', () => openDetail(button.dataset.rdDetail));
        });
        document.querySelectorAll('[data-rd-open]').forEach((button) => {
            button.addEventListener('click', () => openDialog(document.getElementById(button.dataset.rdOpen)));
        });
        document.querySelectorAll('[data-rd-close]').forEach((button) => {
            button.addEventListener('click', () => closeDialog(button.closest('dialog')));
        });
        document.querySelectorAll('dialog.rd-dialog').forEach((dialog) => {
            dialog.addEventListener('click', (event) => { if (event.target === dialog) closeDialog(dialog); });
        });
        document.querySelectorAll('[data-rd-set-dialog]').forEach((button) => {
            button.addEventListener('click', () => {
                const dialog = document.getElementById(button.dataset.rdSetDialog);
                if (!dialog) return;
                dialog.querySelectorAll('[data-rd-set-from]').forEach((input) => {
                    const value = button.dataset[input.dataset.rdSetFrom];
                    if (value !== undefined) input.value = value;
                });
                const who = dialog.querySelector('[data-rd-review-who]');
                if (who && button.dataset.rdLeaveWho) who.textContent = button.dataset.rdLeaveWho;
                openDialog(dialog);
                dialog.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
            });
        });
        document.querySelectorAll('[data-rd-balance-for]').forEach((select) => {
            const sync = () => {
                const option = select.selectedOptions[0];
                const amount = document.getElementById(select.dataset.rdBalanceFor);
                const hint = document.querySelector('[data-rd-balance-hint]');
                if (amount && option?.dataset.balance) {
                    amount.max = option.dataset.balance;
                    amount.value = option.dataset.balance;
                }
                if (hint) hint.textContent = option?.dataset.balance ? `Balance due: ${option.dataset.balanceLabel || option.dataset.balance}` : '';
            };
            select.addEventListener('change', sync);
            sync();
        });

        const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value || '';
        const apiToken = () => document.querySelector('meta[name="api-token"]')?.content || '';
        const toast = (message, type = 'success') => {
            if (window.LarevionUI?.toast) { window.LarevionUI.toast(message, type); return; }
            const node = document.createElement('div');
            node.className = 'rd-flash';
            node.setAttribute('role', 'status');
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 4000);
        };

        document.querySelectorAll('form[data-rd-ajax]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (!form.reportValidity()) return;
                const submit = form.querySelector('[type="submit"]');
                const errorBox = form.querySelector('[data-rd-error]');
                const mode = form.dataset.rdMode || 'json';
                let url = form.dataset.rdAjax;
                const payload = mode === 'json' ? {} : new FormData(form);

                const setValue = (key, value) => {
                    if (mode === 'json') payload[key] = value;
                    else payload.set(key, value);
                };
                const deleteValue = (key) => {
                    if (mode === 'json') delete payload[key];
                    else payload.delete(key);
                };
                const getValue = (key) => mode === 'json'
                    ? (payload[key] ?? new FormData(form).get(key))
                    : payload.get(key);

                if (mode === 'json') {
                    new FormData(form).forEach((value, key) => { payload[key] = value; });
                }

                const contextSelect = form.querySelector('[name="context"][data-rd-context]');
                if (contextSelect) {
                    const [classId, subjectId] = String(contextSelect.value).split(':');
                    const yearId = contextSelect.selectedOptions?.[0]?.dataset?.academicYear;
                    if (!classId || !subjectId || !yearId) {
                        if (errorBox) errorBox.textContent = 'Select an assigned class and subject.';
                        return;
                    }
                    setValue('academic_class_id', classId);
                    setValue('subject_id', subjectId);
                    setValue('academic_year_id', yearId);
                    deleteValue('context');
                }

                const tokenKeys = [...url.matchAll(/\{(\w+)\}/g)].map((match) => match[1]);
                url = url.replace(/\{(\w+)\}/g, (whole, key) => encodeURIComponent(getValue(key) ?? whole));
                tokenKeys.forEach((key) => deleteValue(key));

                if (submit) submit.disabled = true;
                if (errorBox) { errorBox.textContent = ''; errorBox.hidden = true; }
                try {
                    const headers = {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                        ...(apiToken() ? { Authorization: `Bearer ${apiToken()}` } : {}),
                    };
                    if (mode === 'json') headers['Content-Type'] = 'application/json';
                    const response = await fetch(url, {
                        method: form.dataset.rdMethod || 'POST',
                        credentials: 'same-origin',
                        headers,
                        body: mode === 'json' ? JSON.stringify(payload) : payload,
                    });
                    const result = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Unable to save. Please check the form and try again.');
                    }
                    toast(form.dataset.rdSuccess || 'Saved successfully.');
                    closeDialog(form.closest('dialog'));
                    window.setTimeout(() => window.location.reload(), 500);
                } catch (error) {
                    if (errorBox) { errorBox.textContent = error.message; errorBox.hidden = false; }
                    toast(error.message, 'error');
                    if (submit) submit.disabled = false;
                }
            });
        });
    })();
</script>
