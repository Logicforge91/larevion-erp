import { debounce } from './api-client.js';

(() => {
    const config = window.__schoolsConfig;
    const form = document.querySelector('[data-server-table-form]');
    if (!config || !form) return;

    const rows = [...document.querySelectorAll('[data-listing-row]')];
    const cards = [...document.querySelectorAll('[data-listing-card]')];
    const selectedCount = document.querySelector('[data-selection-count]');
    const bulkControls = document.querySelector('[data-bulk-controls]');
    const tableSelectAll = document.querySelector('[data-select-all]');
    const showToast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);
    const columnsStorageKey = 'edunexa.table.schools-directory.columns';
    const readStoredColumns = () => {
        try {
            const stored = JSON.parse(window.localStorage.getItem(columnsStorageKey) || 'null');
            return Array.isArray(stored) && stored.length ? stored : config.visibleColumns;
        } catch {
            return config.visibleColumns;
        }
    };

    const applyColumns = (columns) => {
        const visible = new Set(columns);
        document.querySelectorAll('[data-column-toggle]').forEach((checkbox) => {
            checkbox.checked = visible.has(checkbox.value);
        });
        ['name', 'branch', 'students', 'plan', 'status', 'updated'].forEach((column) => {
            document.querySelectorAll(`.column-${column}`).forEach((cell) => {
                cell.hidden = !visible.has(column);
            });
        });
        window.localStorage.setItem(columnsStorageKey, JSON.stringify([...visible]));
    };

    const selectedIds = () => [...new Set(
        [...document.querySelectorAll('[data-row-select]:checked')]
            .map((checkbox) => checkbox.closest('[data-id]')?.dataset.id)
            .filter(Boolean),
    )];

    const updateSelection = () => {
        const selected = selectedIds().length;
        if (selectedCount) {
            selectedCount.textContent = `${selected} selected`;
            selectedCount.hidden = selected === 0;
        }
        if (bulkControls) bulkControls.hidden = selected === 0;
        if (tableSelectAll) {
            const pageRows = rows.filter((row) => !row.hidden);
            const checked = pageRows.filter((row) => row.querySelector('[data-row-select]')?.checked);
            tableSelectAll.checked = pageRows.length > 0 && checked.length === pageRows.length;
            tableSelectAll.indeterminate = checked.length > 0 && checked.length < pageRows.length;
        }
    };

    const submitTableForm = () => {
        form.querySelector('[name="page"]')?.remove();
        form.requestSubmit();
    };

    form.querySelector('[data-listing-search]')?.addEventListener('input', debounce(submitTableForm, 350));
    form.querySelectorAll('[data-filter-status], [data-filter-branch], [data-filter-plan], [name="per_page"]').forEach((control) => {
        control.addEventListener('change', submitTableForm);
    });
    const resetTable = () => {
        const search = form.querySelector('[name="search"]');
        const sort = form.querySelector('[name="sort"]');
        const direction = form.querySelector('[name="direction"]');
        if (search) search.value = '';
        form.querySelectorAll('[data-filter-status], [data-filter-branch], [data-filter-plan]').forEach((control) => { control.value = ''; });
        if (sort) sort.value = 'name';
        if (direction) direction.value = 'asc';
        submitTableForm();
    };
    document.querySelectorAll('[data-filter-reset]').forEach((button) => button.addEventListener('click', resetTable));
    form.querySelector('[data-filter-toggle]')?.addEventListener('click', (event) => {
        const panel = form.querySelector('[data-advanced-filters]');
        if (!panel) return;
        panel.hidden = !panel.hidden;
        panel.classList.toggle('is-open', !panel.hidden);
        event.currentTarget.setAttribute('aria-expanded', String(!panel.hidden));
    });
    form.querySelectorAll('[data-sort]').forEach((button) => button.addEventListener('click', () => {
        const sort = form.querySelector('[name="sort"]');
        const direction = form.querySelector('[name="direction"]');
        direction.value = sort.value === button.dataset.sort && direction.value === 'asc' ? 'desc' : 'asc';
        sort.value = button.dataset.sort;
        submitTableForm();
    }));

    const savedViewSelect = document.querySelector('[data-saved-view]');
    savedViewSelect?.addEventListener('change', (event) => {
        const option = event.currentTarget.selectedOptions[0];
        if (!option?.dataset.state) return;
        let state;
        try {
            state = JSON.parse(option.dataset.state);
        } catch {
            return;
        }
        if (Array.isArray(state.columns) && state.columns.length) {
            window.localStorage.setItem(columnsStorageKey, JSON.stringify(state.columns));
        }
        const params = new URLSearchParams({ workspace: 'platform' });
        Object.entries(state).forEach(([key, value]) => {
            if (key !== 'columns' && value !== null && value !== '') params.set(key, value);
        });
        window.location.href = `${config.baseUrl}?${params.toString()}`;
    });
    document.querySelector('[data-save-view]')?.addEventListener('click', () => {
        const name = window.prompt('Name this saved table view:');
        if (!name?.trim()) return;
        const saveForm = document.createElement('form');
        saveForm.method = 'POST';
        saveForm.action = config.savedViewUrl;
        const addField = (key, value) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = value;
            saveForm.append(input);
        };
        addField('_token', config.csrf);
        addField('name', name.trim());
        ['search', 'status', 'branch', 'plan', 'sort', 'direction', 'per_page'].forEach((key) => {
            const field = form.querySelector(`[name="${key}"]`);
            if (field?.value) addField(`state[${key}]`, field.value);
        });
        readStoredColumns().forEach((column) => addField('state[columns][]', column));
        document.body.append(saveForm);
        saveForm.submit();
    });

    tableSelectAll?.addEventListener('change', (event) => {
        rows.filter((row) => !row.hidden).forEach((row) => {
            row.querySelector('[data-row-select]').checked = event.target.checked;
        });
        cards.filter((card) => !card.hidden).forEach((card) => {
            card.querySelector('[data-row-select]').checked = event.target.checked;
        });
        updateSelection();
    });
    document.querySelectorAll('[data-row-select]').forEach((checkbox) => checkbox.addEventListener('change', (event) => {
        const id = event.currentTarget.closest('[data-id]')?.dataset.id;
        document.querySelectorAll(`[data-id="${id}"] [data-row-select]`).forEach((peer) => {
            peer.checked = event.currentTarget.checked;
        });
        updateSelection();
    }));

    let modalOpener = null;
    const openModal = (modal) => {
        if (!modal) return;
        modalOpener = document.activeElement;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        modal.querySelector('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled])')?.focus();
    };
    const closeModal = (modal) => {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        modalOpener?.focus?.();
        modalOpener = null;
    };
    document.querySelectorAll('.ui-modal').forEach((modal) => modal.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;
        const focusable = [...modal.querySelectorAll('button:not([disabled]), [href], input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled])')];
        if (!focusable.length) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    }));

    const confirmModal = document.querySelector('[data-confirm-modal]');
    const editModal = document.querySelector('[data-edit-modal]');
    const editForm = document.querySelector('[data-edit-form]');
    const mutationControls = [...document.querySelectorAll('[data-bulk-apply], [data-confirm-accept], [data-import-input], [data-delete-record]:not(:disabled)')];
    let directoryMutationPending = false;
    const submitDirectoryMutation = (mutationForm) => {
        if (directoryMutationPending) return;
        directoryMutationPending = true;
        mutationControls.forEach((control) => { control.disabled = true; });
        mutationForm.requestSubmit();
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
            const mutationForm = document.createElement('form');
            mutationForm.method = 'POST';
            mutationForm.action = `${config.baseUrl}/${target.dataset.id}`;
            mutationForm.innerHTML = `<input type="hidden" name="_token" value="${config.csrf}"><input type="hidden" name="_method" value="DELETE">`;
            document.body.append(mutationForm);
            submitDirectoryMutation(mutationForm);
        };
        openModal(confirmModal);
    }));
    document.querySelector('[data-confirm-accept]')?.addEventListener('click', () => confirmAction?.());
    document.querySelectorAll('[data-confirm-cancel]').forEach((button) => button.addEventListener('click', () => closeModal(confirmModal)));
    document.querySelectorAll('[data-row-edit]').forEach((button) => button.addEventListener('click', (event) => {
        const target = event.currentTarget.closest('[data-listing-row], [data-listing-card]');
        editForm.action = `${config.baseUrl}/${target.dataset.id}`;
        editForm.querySelector('[data-edit-field="name"]').value = target.dataset.name || '';
        editForm.querySelector('[data-edit-field="email"]').value = target.dataset.email || '';
        editForm.querySelector('[data-edit-field="phone"]').value = target.dataset.phone || '';
        editForm.querySelector('[data-edit-field="address"]').value = target.dataset.address || '';
        editForm.querySelector('[data-edit-field="status"]').value = target.dataset.status || 'active';
        openModal(editModal);
    }));
    document.querySelector('[data-bulk-apply]')?.addEventListener('click', () => {
        const action = document.querySelector('[data-bulk-action]').value;
        const ids = selectedIds();
        if (!action) return showToast('Choose a bulk action first.', 'warning');
        if (!ids.length) return showToast('Select at least one school.', 'warning');
        const submit = () => {
            const mutationForm = document.createElement('form');
            mutationForm.method = 'POST';
            mutationForm.action = config.bulkUrl;
            mutationForm.innerHTML = `<input type="hidden" name="_token" value="${config.csrf}"><input type="hidden" name="action" value="${action}">${ids.map((id) => `<input type="hidden" name="ids[]" value="${id}">`).join('')}`;
            document.body.append(mutationForm);
            submitDirectoryMutation(mutationForm);
        };
        if (action === 'delete') {
            confirmAction = submit;
            document.querySelector('[data-confirm-copy]').textContent = `This will remove ${ids.length} selected schools. This action cannot be undone.`;
            openModal(confirmModal);
            return;
        }
        submit();
    });
    document.querySelector('[data-import-input]')?.addEventListener('change', (event) => {
        const file = event.target.files[0];
        if (!file) return;
        if (file.size > 5 * 1024 * 1024) return showToast('Import files must be smaller than 5 MB.', 'error');
        const importFile = document.querySelector('[data-import-file]');
        importFile.files = event.target.files;
        submitDirectoryMutation(document.querySelector('[data-import-form]'));
    });

    const columnsMenu = document.querySelector('[data-columns-menu]');
    document.querySelector('[data-columns-toggle]')?.addEventListener('click', (event) => {
        columnsMenu.hidden = !columnsMenu.hidden;
        event.currentTarget.setAttribute('aria-expanded', String(!columnsMenu.hidden));
    });
    document.querySelectorAll('[data-column-toggle]').forEach((checkbox) => checkbox.addEventListener('change', () => {
        applyColumns([...document.querySelectorAll('[data-column-toggle]:checked')].map((item) => item.value));
    }));
    document.querySelectorAll('[data-view-target]').forEach((button) => button.addEventListener('click', () => {
        const view = button.dataset.viewTarget;
        document.querySelector('[data-table-view]').hidden = view !== 'table';
        document.querySelector('[data-grid-view]').hidden = view !== 'grid';
        document.querySelectorAll('[data-view-target]').forEach((item) => {
            const active = item === button;
            item.classList.toggle('is-active', active);
            item.setAttribute('aria-pressed', String(active));
        });
    }));
    document.querySelector('[data-open-create]')?.addEventListener('click', () => openModal(document.querySelector('[data-create-modal]')));
    document.querySelectorAll('[data-create-close]').forEach((button) => button.addEventListener('click', () => closeModal(document.querySelector('[data-create-modal]'))));
    document.querySelectorAll('[data-edit-close]').forEach((button) => button.addEventListener('click', () => closeModal(editModal)));
    document.addEventListener('keydown', (event) => {
        if (event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
            event.preventDefault();
            form.querySelector('[data-listing-search]')?.focus();
        }
        if (event.key === 'Escape') {
            closeModal(confirmModal);
            closeModal(document.querySelector('[data-create-modal]'));
            closeModal(editModal);
            if (columnsMenu) columnsMenu.hidden = true;
        }
    });

    applyColumns(readStoredColumns());
    updateSelection();
})();
