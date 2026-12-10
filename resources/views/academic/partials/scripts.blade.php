<script>
    (() => {
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'academic-toast is-visible';
            node.setAttribute('role', 'status');
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 3200);
        };

        const request = async (path, method = 'GET', payload = null) => {
            const apiToken = document.querySelector('meta[name="api-token"]')?.content;
            const response = await fetch(path, {
                method,
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    ...(apiToken ? { 'Authorization': `Bearer ${apiToken}` } : {}),
                },
                body: payload ? JSON.stringify(payload) : undefined,
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                const errors = Object.values(result.errors ?? {}).flat().join(' ');
                throw new Error(errors || result.message || 'The academic request failed.');
            }
            return result.data;
        };

        document.querySelectorAll('[data-academic-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.academicToast)));
        document.querySelectorAll('[data-academic-toggle]').forEach((button) => button.addEventListener('click', () => {
            const panel = document.getElementById(button.dataset.academicToggle);
            if (!panel) return;
            panel.hidden = !panel.hidden;
            if (!panel.hidden) {
                panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
                panel.querySelector('input, select')?.focus();
            }
        }));

        document.querySelectorAll('[data-academic-create]').forEach((form) => form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const formElement = event.currentTarget;
            const submit = formElement.querySelector('[type="submit"]');
            const payload = Object.fromEntries(new FormData(formElement));
            const type = formElement.dataset.academicCreate;
            const classId = payload.academic_class_id;
            const paths = {
                class: '/api/v1/classes',
                section: `/api/v1/classes/${classId}/sections`,
                subject: '/api/v1/subjects',
                allocation: '/api/v1/teacher-allocations',
            };
            delete payload.academic_class_id;
            if (type === 'section' || type === 'allocation') payload.academic_class_id = Number(classId);
            for (const key of ['academic_year_id', 'class_teacher_id', 'teacher_id', 'capacity', 'maximum_marks', 'periods_per_week']) {
                if (payload[key] === '') {
                    delete payload[key];
                } else if (payload[key] !== undefined) {
                    payload[key] = Number(payload[key]);
                }
            }
            submit.disabled = true;
            try {
                await request(paths[type], 'POST', payload);
                toast(`${type[0].toUpperCase()}${type.slice(1)} saved.`);
                window.location.reload();
            } catch (error) {
                toast(error.message);
                submit.disabled = false;
            }
        }));
        document.querySelector('[data-open-academic-year-form]')?.addEventListener('click', () => {
            document.querySelector('[data-academic-year-form]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            document.querySelector('[data-academic-year-create] [name="name"]')?.focus();
        });

        const yearForm = document.querySelector('[data-academic-year-create]');
        yearForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const submit = form.querySelector('[type="submit"]');
            const payload = Object.fromEntries(new FormData(form));
            payload.is_current = form.elements.is_current.checked;
            submit.disabled = true;
            try {
                await request('/api/v1/academic-years', 'POST', payload);
                toast('Academic year created.');
                window.location.reload();
            } catch (error) {
                toast(error.message);
                submit.disabled = false;
            }
        });

        document.querySelectorAll('[data-academic-activate]').forEach((button) => button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                await request(`/api/v1/academic-years/${button.dataset.academicActivate}/activate`, 'POST');
                window.location.reload();
            } catch (error) {
                toast(error.message);
                button.disabled = false;
            }
        }));

        document.querySelectorAll('[data-academic-close]').forEach((button) => button.addEventListener('click', async () => {
            if (!window.confirm('Close this academic year? Closed years cannot be reactivated.')) return;
            button.disabled = true;
            try {
                await request(`/api/v1/academic-years/${button.dataset.academicClose}/close`, 'POST');
                window.location.reload();
            } catch (error) {
                toast(error.message);
                button.disabled = false;
            }
        }));

        const termPanel = document.querySelector('[data-academic-term-panel]');
        const openTermForm = document.querySelector('[data-open-academic-term-form]');
        if (openTermForm && !termPanel) {
            openTermForm.disabled = true;
            openTermForm.title = 'Create an academic year before adding terms.';
        }
        openTermForm?.addEventListener('click', () => {
            if (!termPanel) return;
            termPanel.hidden = false;
            termPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
            termPanel.querySelector('[name="academic_year_id"]')?.focus();
        });
        document.querySelector('[data-academic-term-create]')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const submit = form.querySelector('[type="submit"]');
            submit.disabled = true;
            try {
                await request('/api/v1/academic-terms', 'POST', Object.fromEntries(new FormData(form)));
                toast('Academic term created.');
                window.location.reload();
            } catch (error) {
                toast(error.message);
                submit.disabled = false;
            }
        });

        const search = document.querySelector('[data-academic-search]');
        const filters = [...document.querySelectorAll('[data-academic-filter]')];
        const rows = [...document.querySelectorAll('[data-academic-row]')];
        const visibleCount = document.querySelector('[data-academic-visible-count]');
        const footerCount = document.querySelector('[data-academic-footer-count]');
        const empty = document.querySelector('[data-academic-empty]');
        const applyFilters = () => {
            const query = (search?.value || '').trim().toLowerCase();
            let visible = 0;
            rows.forEach((row) => {
                const matchesSearch = !query || row.dataset.search.includes(query);
                const matchesFilters = filters.every((filter) => !filter.value || row.dataset[filter.dataset.academicFilter] === filter.value.toLowerCase());
                const show = matchesSearch && matchesFilters;
                row.hidden = !show;
                if (show) visible += 1;
            });
            if (visibleCount) visibleCount.textContent = visible;
            if (footerCount) footerCount.textContent = visible;
            if (empty) empty.hidden = visible !== 0;
        };
        search?.addEventListener('input', applyFilters);
        filters.forEach((filter) => filter.addEventListener('change', applyFilters));
        document.querySelector('[data-academic-reset]')?.addEventListener('click', () => {
            if (search) search.value = '';
            filters.forEach((filter) => { filter.value = ''; });
            applyFilters();
        });

        document.querySelectorAll('[data-calendar-view]').forEach((button) => button.addEventListener('click', () => {
            document.querySelectorAll('[data-calendar-view]').forEach((item) => item.classList.toggle('is-active', item === button));
            const grid = document.querySelector('[data-calendar-grid]');
            if (grid) grid.dataset.view = button.dataset.calendarView;
            toast(`${button.textContent} calendar view selected`);
        }));

        const selectAll = document.querySelector('[data-promotion-select-all]');
        const promotionChecks = [...document.querySelectorAll('[data-promotion-student]')];
        const promotionCount = document.querySelector('[data-promotion-count]');
        const updatePromotionCount = () => { if (promotionCount) promotionCount.textContent = promotionChecks.filter((check) => check.checked).length; };
        selectAll?.addEventListener('change', () => { promotionChecks.filter((check) => !check.disabled).forEach((check) => { check.checked = selectAll.checked; }); updatePromotionCount(); });
        promotionChecks.forEach((check) => check.addEventListener('change', updatePromotionCount));
    })();
</script>
