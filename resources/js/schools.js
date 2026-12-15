import { debounce } from './api-client.js';

(() => {

                const rows = [...document.querySelectorAll('[data-listing-row]')];
                const cards = [...document.querySelectorAll('[data-listing-card]')];
                const state = { query: window.__schoolsConfig.search, status: '', branch: '', plan: '', sort: 'name', direction: 'asc', page: 1, view: 'table' };
                const pageSize = 4;
                const selectedCount = document.querySelector('[data-selection-count]');
                const bulkControls = document.querySelector('[data-bulk-controls]');
                const showToast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);
                const selectedIds = () => [...new Set([...document.querySelectorAll('[data-row-select]:checked')].map((checkbox) => checkbox.closest('[data-id]')?.dataset.id).filter(Boolean))];
                const updateSelection = () => {
                    const selected = selectedIds().length;
                    selectedCount.textContent = `${selected} selected`;
                    selectedCount.hidden = selected === 0;
                    bulkControls.hidden = selected === 0;
                    const connectedRows = rows.filter((row) => row.isConnected && !row.hidden);
                    document.querySelector('[data-select-all]').checked = connectedRows.length > 0 && connectedRows.every((row) => row.querySelector('[data-row-select]').checked);
                };
                const matches = (item) => {
                    const query = state.query.trim().toLowerCase();
                    return (!query || item.dataset.search.includes(query))
                        && (!state.status || item.dataset.status === state.status)
                        && (!state.branch || item.dataset.branch.split(',').map((branch) => branch.trim()).includes(state.branch))
                        && (!state.plan || item.dataset.plan === state.plan);
                };
                const filtered = () => rows.filter((item) => item.isConnected && matches(item)).sort((a, b) => {
                    const first = (a.dataset[state.sort] || '').toLowerCase();
                    const second = (b.dataset[state.sort] || '').toLowerCase();
                    const result = ['students', 'updated'].includes(state.sort)
                        ? Number(first.replaceAll(',', '')) - Number(second.replaceAll(',', ''))
                        : first.localeCompare(second);
                    return state.direction === 'asc' ? result : -result;
                });
                const cardsById = new Map(cards.map((card) => [card.dataset.id, card]));
                const tableBody = document.querySelector('[data-table-view] tbody');
                const gridView = document.querySelector('[data-grid-view]');
                const sortControls = [...document.querySelectorAll('[data-sort]')];
                const render = () => {
                    const items = filtered();
                    const totalPages = Math.max(1, Math.ceil(items.length / pageSize));
                    state.page = Math.min(state.page, totalPages);
                    const visibleIds = new Set(items.slice((state.page - 1) * pageSize, state.page * pageSize).map((item) => item.dataset.id));
                    rows.forEach((row) => { row.hidden = !visibleIds.has(row.dataset.id); });
                    cards.forEach((card) => { card.hidden = !visibleIds.has(card.dataset.id); });
                    items.filter((row) => visibleIds.has(row.dataset.id)).forEach((row) => {
                        tableBody.append(row);
                        const card = cardsById.get(row.dataset.id);
                        if (card) gridView.append(card);
                    });
                    sortControls.forEach((control) => {
                        const heading = control.closest('th');
                        if (control.dataset.sort === state.sort) {
                            heading?.setAttribute('aria-sort', state.direction === 'asc' ? 'ascending' : 'descending');
                        } else {
                            heading?.removeAttribute('aria-sort');
                        }
                    });
                    document.querySelector('[data-record-count]').textContent = `${items.length} ${items.length === 1 ? 'record' : 'records'}`;
                    document.querySelector('[data-listing-empty]').hidden = items.length !== 0;
                    document.querySelector('[data-page-info]').textContent = items.length ? `Showing ${(state.page - 1) * pageSize + 1}â€“${Math.min(state.page * pageSize, items.length)} of ${items.length}` : 'Showing 0 of 0';
                    document.querySelector('[data-page-prev]').disabled = state.page === 1;
                    document.querySelector('[data-page-next]').disabled = state.page === totalPages;
                    document.querySelectorAll('[data-page-button]').forEach((button) => button.classList.toggle('is-current', Number(button.dataset.pageButton) === state.page));
                    document.querySelector('[data-page-button="2"]').hidden = totalPages < 2;
                    updateSelection();
                };
                let modalOpener = null;
                const openModal = (modal) => { modalOpener = document.activeElement; modal.classList.add('is-open'); modal.setAttribute('aria-hidden', 'false'); modal.querySelector('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled])')?.focus() ?? modal.querySelector('[data-confirm-cancel], [data-create-close], [data-edit-close]')?.focus(); };
                const closeModal = (modal) => { modal.classList.remove('is-open'); modal.setAttribute('aria-hidden', 'true'); modalOpener?.focus?.(); modalOpener = null; };
                document.querySelectorAll('.ui-modal').forEach((modal) => modal.addEventListener('keydown', (event) => {
                    if (event.key !== 'Tab') return;
                    const focusable = [...modal.querySelectorAll('button:not([disabled]), [href], input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled])')];
                    if (focusable.length === 0) return;
                    const first = focusable[0]; const last = focusable[focusable.length - 1];
                    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
                }));
                const confirmModal = document.querySelector('[data-confirm-modal]');
                const editModal = document.querySelector('[data-edit-modal]');
                const editForm = document.querySelector('[data-edit-form]');
                const mutationControls = [...document.querySelectorAll('[data-bulk-apply], [data-confirm-accept], [data-import-input], [data-delete-record]:not(:disabled)')];
                let directoryMutationPending = false;
                const submitDirectoryMutation = (form) => {
                    if (directoryMutationPending) return;
                    directoryMutationPending = true;
                    mutationControls.forEach((control) => { control.disabled = true; });
                    form.requestSubmit();
                };
                window.addEventListener('pageshow', () => {
                    if (!directoryMutationPending) return;
                    directoryMutationPending = false;
                    mutationControls.forEach((control) => { control.disabled = false; });
                });
                let confirmAction = null;
                document.querySelectorAll('[data-delete-record]').forEach((button) => button.addEventListener('click', (event) => {
                    const target = event.currentTarget.closest('[data-listing-row], [data-listing-card]');
                    const name = target?.dataset.name || 'this school';
                    document.querySelector('[data-confirm-copy]').textContent = `This will remove ${name} from the active directory. This action cannot be undone.`;
                    confirmAction = () => {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = `${window.__schoolsConfig.baseUrl}/${target.dataset.id}`;
                        form.innerHTML = `<input type="hidden" name="_token" value="${window.__schoolsConfig.csrf}"><input type="hidden" name="_method" value="DELETE">`;
                        document.body.append(form);
                        submitDirectoryMutation(form);
                    };
                    openModal(confirmModal);
                }));
                document.querySelector('[data-confirm-accept]').addEventListener('click', () => confirmAction?.());
                document.querySelectorAll('[data-confirm-cancel]').forEach((button) => button.addEventListener('click', () => closeModal(confirmModal)));
                document.querySelectorAll('[data-row-edit]').forEach((button) => button.addEventListener('click', (event) => {
                    const target = event.currentTarget.closest('[data-listing-row], [data-listing-card]');
                    editForm.action = `${window.__schoolsConfig.baseUrl}/${target.dataset.id}`;
                    editForm.querySelector('[data-edit-field="name"]').value = target.dataset.name || '';
                    editForm.querySelector('[data-edit-field="email"]').value = target.dataset.email || '';
                    editForm.querySelector('[data-edit-field="phone"]').value = target.dataset.phone || '';
                    editForm.querySelector('[data-edit-field="address"]').value = target.dataset.address || '';
                    editForm.querySelector('[data-edit-field="status"]').value = target.dataset.status || 'active';
                    openModal(editModal);
                }));
                document.querySelector('[data-listing-search]')?.addEventListener('input', debounce((event) => { state.query = event.target.value; state.page = 1; render(); }, 180));
                [['[data-filter-status]', 'status'], ['[data-filter-branch]', 'branch'], ['[data-filter-plan]', 'plan']].forEach(([selector, key]) => document.querySelector(selector).addEventListener('change', (event) => { state[key] = event.target.value; state.page = 1; render(); }));
                document.querySelectorAll('[data-filter-reset]').forEach((button) => button.addEventListener('click', () => { state.query = state.status = state.branch = state.plan = ''; state.page = 1; document.querySelector('[data-listing-search]').value = ''; document.querySelectorAll('[data-advanced-filters] select').forEach((select) => { select.value = ''; }); render(); }));
                document.querySelector('[data-filter-toggle]').addEventListener('click', (event) => { const panel = document.querySelector('[data-advanced-filters]'); panel.hidden = !panel.hidden; panel.classList.toggle('is-open', !panel.hidden); event.currentTarget.setAttribute('aria-expanded', String(!panel.hidden)); });
                document.querySelectorAll('[data-sort]').forEach((button) => button.addEventListener('click', () => { state.direction = state.sort === button.dataset.sort && state.direction === 'asc' ? 'desc' : 'asc'; state.sort = button.dataset.sort; render(); }));
                document.querySelector('[data-select-all]').addEventListener('change', (event) => { rows.filter((row) => !row.hidden).forEach((row) => { row.querySelector('[data-row-select]').checked = event.target.checked; }); cards.filter((card) => !card.hidden).forEach((card) => { card.querySelector('[data-row-select]').checked = event.target.checked; }); updateSelection(); });
                document.querySelectorAll('[data-row-select]').forEach((checkbox) => checkbox.addEventListener('change', (event) => { const id = event.currentTarget.closest('[data-id]')?.dataset.id; document.querySelectorAll(`[data-id="${id}"] [data-row-select]`).forEach((peer) => { peer.checked = event.currentTarget.checked; }); updateSelection(); }));
                document.querySelector('[data-bulk-apply]').addEventListener('click', () => {
                    const action = document.querySelector('[data-bulk-action]').value;
                    const ids = selectedIds();
                    if (!action) return showToast('Choose a bulk action first.', 'warning');
                    if (!ids.length) return showToast('Select at least one school.', 'warning');
                    const submit = () => {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = window.__schoolsConfig.bulkUrl;
                        form.innerHTML = `<input type="hidden" name="_token" value="${window.__schoolsConfig.csrf}"><input type="hidden" name="action" value="${action}">${ids.map((id) => `<input type="hidden" name="ids[]" value="${id}">`).join('')}`;
                        document.body.append(form);
                        submitDirectoryMutation(form);
                    };
                    if (action === 'delete') {
                        confirmAction = submit;
                        document.querySelector('[data-confirm-copy]').textContent = `This will remove ${ids.length} selected schools. This action cannot be undone.`;
                        openModal(confirmModal);
                        return;
                    }
                    submit();
                });
                document.querySelector('[data-export]').addEventListener('click', () => { const csv = ['School,Branch,Students,Plan,Status,Last updated', ...filtered().map((row) => [row.dataset.name, row.dataset.branch, row.querySelector('.column-students')?.textContent.trim(), row.dataset.plan, row.dataset.status, row.querySelector('.column-updated')?.textContent.trim()].map((value) => `"${String(value).replaceAll('"', '""')}"`).join(','))].join('\n'); const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv' })); const link = document.createElement('a'); link.href = url; link.download = 'schools-export.csv'; link.click(); URL.revokeObjectURL(url); showToast('Your filtered school list is downloading.', 'success'); });
                document.querySelector('[data-import-input]').addEventListener('change', (event) => { const file = event.target.files[0]; if (!file) return; if (file.size > 5 * 1024 * 1024) return showToast('Import files must be smaller than 5 MB.', 'error'); const importFile = document.querySelector('[data-import-file]'); importFile.files = event.target.files; submitDirectoryMutation(document.querySelector('[data-import-form]')); });
                const columnsMenu = document.querySelector('[data-columns-menu]');
                document.querySelector('[data-columns-toggle]').addEventListener('click', () => { columnsMenu.hidden = !columnsMenu.hidden; });
                document.querySelectorAll('[data-column-toggle]').forEach((checkbox) => checkbox.addEventListener('change', (event) => { document.querySelectorAll(`.column-${event.target.value}`).forEach((cell) => { cell.hidden = !event.target.checked; }); }));
                document.querySelectorAll('[data-view-target]').forEach((button) => button.addEventListener('click', () => { state.view = button.dataset.viewTarget; document.querySelector('[data-table-view]').hidden = state.view !== 'table'; document.querySelector('[data-grid-view]').hidden = state.view !== 'grid'; document.querySelector('[data-view-toggle]')?.setAttribute('data-view', state.view); document.querySelectorAll('[data-view-target]').forEach((item) => { const isActive = item === button; item.classList.toggle('is-active', isActive); item.setAttribute('aria-pressed', String(isActive)); }); render(); }));
                document.querySelectorAll('[data-page-button]').forEach((button) => button.addEventListener('click', () => { state.page = Number(button.dataset.pageButton); render(); }));
                document.querySelector('[data-page-prev]').addEventListener('click', () => { state.page--; render(); });
                document.querySelector('[data-page-next]').addEventListener('click', () => { state.page++; render(); });
                const createModal = document.querySelector('[data-create-modal]');
                document.querySelector('[data-open-create]').addEventListener('click', () => openModal(createModal));
                document.querySelectorAll('[data-create-close]').forEach((button) => button.addEventListener('click', () => closeModal(createModal)));
                document.querySelectorAll('[data-edit-close]').forEach((button) => button.addEventListener('click', () => closeModal(editModal)));
                document.addEventListener('keydown', (event) => { if (event.key === '/') { const target = document.activeElement; if (!['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) { event.preventDefault(); document.querySelector('[data-listing-search]').focus(); } } if (event.key === 'Escape') { closeModal(confirmModal); closeModal(createModal); closeModal(editModal); columnsMenu.hidden = true; } });
                document.querySelector('[data-listing-search]').value = state.query;
                render();
            })();
