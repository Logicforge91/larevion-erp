import { debounce } from './api-client.js';

(() => {
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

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
            const result = await window.EdunexaUI.readApiResponse(response, 'The academic request failed.');
            return result.data;
        };

        document.querySelectorAll('[data-academic-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.academicToast)));
        document.querySelectorAll('[data-academic-toast*="filters opened"]').forEach((button) => button.addEventListener('click', () => {
            button.closest('.module-toolbar')?.querySelector('[data-academic-filter]')?.focus();
        }));

        const academicData = window.schoolAdminAcademicData || {};
        const calendarGrid = document.querySelector('[data-calendar-grid]');
        let calendarView = 'month';
        let renderCalendar = () => {};
        if (calendarGrid) {
            const calendarLabel = document.querySelector('[data-calendar-label]');
            const calendarEvents = academicData.calendarEvents || [];
            const currentCalendarMonth = new Date(`${calendarGrid.dataset.calendarMonth}T00:00:00`);
            const today = new Date();
            const dateKey = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
            const eventsForDay = (key) => calendarEvents.filter((event) => event.starts_on && event.ends_on && key >= event.starts_on && key <= event.ends_on);
            renderCalendar = () => {
                const weekdays = [...calendarGrid.querySelectorAll(':scope > span')].slice(0, 7);
                calendarGrid.replaceChildren(...weekdays);
                const firstDay = new Date(currentCalendarMonth.getFullYear(), currentCalendarMonth.getMonth(), 1);
                const leadingBlanks = calendarView === 'month' ? (firstDay.getDay() + 6) % 7 : 0;
                const dates = [];
                if (calendarView === 'month') {
                    const daysInMonth = new Date(currentCalendarMonth.getFullYear(), currentCalendarMonth.getMonth() + 1, 0).getDate();
                    for (let day = 1; day <= daysInMonth; day += 1) {
                        dates.push(new Date(currentCalendarMonth.getFullYear(), currentCalendarMonth.getMonth(), day));
                    }
                } else if (calendarView === 'week') {
                    const weekStart = new Date(currentCalendarMonth);
                    weekStart.setDate(weekStart.getDate() - ((weekStart.getDay() + 6) % 7));
                    for (let day = 0; day < 7; day += 1) {
                        const date = new Date(weekStart);
                        date.setDate(weekStart.getDate() + day);
                        dates.push(date);
                    }
                } else {
                    dates.push(new Date(currentCalendarMonth));
                }
                for (let index = 0; index < leadingBlanks; index += 1) {
                    const blank = document.createElement('span');
                    blank.setAttribute('aria-hidden', 'true');
                    calendarGrid.append(blank);
                }
                for (const date of dates) {
                    const key = dateKey(date);
                    const events = eventsForDay(key);
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.setAttribute('aria-label', `${date.toLocaleDateString(undefined, { month: 'long', day: 'numeric', year: 'numeric' })}${events.length ? `: ${events.map((event) => event.title).join(', ')}` : ''}`);
                    button.classList.toggle('is-today', key === dateKey(today));
                    button.innerHTML = `<b>${date.getDate()}</b>`;
                    if (events.length) {
                        button.title = events.map((event) => `${event.title} · ${event.type}`).join('\n');
                        button.dataset.eventCount = String(events.length);
                    }
                    button.addEventListener('click', () => toast(events.length ? events.map((event) => `${event.title} · ${event.type}`).join(' | ') : 'No calendar events recorded for this day.'));
                    calendarGrid.append(button);
                }
                calendarGrid.dataset.view = calendarView;
                if (calendarLabel) {
                    if (calendarView === 'month') {
                        calendarLabel.textContent = currentCalendarMonth.toLocaleDateString(undefined, { month: 'long', year: 'numeric' });
                    } else if (calendarView === 'week') {
                        const start = dates[0];
                        const end = dates[dates.length - 1];
                        calendarLabel.textContent = `${start.toLocaleDateString(undefined, { month: 'short', day: 'numeric' })} – ${end.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' })}`;
                    } else {
                        calendarLabel.textContent = currentCalendarMonth.toLocaleDateString(undefined, { month: 'long', day: 'numeric', year: 'numeric' });
                    }
                }
            };
            document.querySelector('[data-academic-calendar-nav="previous"]')?.addEventListener('click', () => {
                if (calendarView === 'month') currentCalendarMonth.setMonth(currentCalendarMonth.getMonth() - 1);
                if (calendarView === 'week') currentCalendarMonth.setDate(currentCalendarMonth.getDate() - 7);
                if (calendarView === 'day') currentCalendarMonth.setDate(currentCalendarMonth.getDate() - 1);
                renderCalendar();
            });
            document.querySelector('[data-academic-calendar-nav="next"]')?.addEventListener('click', () => {
                if (calendarView === 'month') currentCalendarMonth.setMonth(currentCalendarMonth.getMonth() + 1);
                if (calendarView === 'week') currentCalendarMonth.setDate(currentCalendarMonth.getDate() + 7);
                if (calendarView === 'day') currentCalendarMonth.setDate(currentCalendarMonth.getDate() + 1);
                renderCalendar();
            });
            document.querySelector('[data-academic-calendar-today]')?.addEventListener('click', () => {
                currentCalendarMonth.setTime(today.getTime());
                renderCalendar();
            });
            renderCalendar();
        }
        const rowIndex = (button) => {
            const row = button.closest('tr[data-academic-row]');
            if (!row) return -1;
            return [...row.parentElement.querySelectorAll('tr[data-academic-row]')].indexOf(row);
        };
        const eventIndex = (button) => {
            const item = button.closest('.academic-event-list > div');
            if (!item) return -1;
            return [...item.parentElement.querySelectorAll(':scope > div')].indexOf(item);
        };
        const editAcademicRecord = async (button, path, payload, message) => {
            button.disabled = true;
            try {
                await request(path, 'PATCH', payload);
                toast(message);
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                toast(error.message, 'error');
                button.disabled = false;
            }
        };
        const addAcademicDelete = (selector, records, path, label) => {
            document.querySelectorAll(selector).forEach((row, index) => {
                const record = records?.[index];
                if (!record?.id || row.querySelector('[data-academic-delete]')) return;
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'academic-row-action academic-row-action--danger';
                button.dataset.academicDelete = 'true';
                button.textContent = 'Delete';
                button.addEventListener('click', async () => {
                    const confirmed = await window.EdunexaUI.confirm({ heading: `Delete this ${label}?`, message: 'This action cannot be undone.', action: 'Delete', danger: true });
                    if (!confirmed) return;
                    try {
                        await request(`${path}/${record.id}`, 'DELETE');
                        window.location.reload();
                    } catch (error) {
                        toast(error.message, 'error');
                    }
                });
                const actions = row.querySelector('.academic-row-actions');
                if (actions) actions.append(button);
                else row.querySelector('td:last-child')?.append(button);
            });
        };

        document.querySelectorAll('[data-academic-toast="Class editing enabled"]').forEach((button) => button.addEventListener('click', async () => {
            const record = academicData.classes?.[rowIndex(button)];
            if (!record) return;
            const values = await window.EdunexaUI.form({ heading: 'Edit class', fields: [{ name: 'name', label: 'Class name', value: record.name }, { name: 'code', label: 'Class code', value: record.code }, { name: 'capacity', label: 'Student capacity', value: record.capacity, type: 'number', min: 1 }] });
            if (!values) return;
            editAcademicRecord(button, `/api/v1/classes/${record.id}`, { ...values, capacity: Number(values.capacity) }, 'Class updated.');
        }));
        document.querySelectorAll('[data-academic-toast="Subject editing enabled"]').forEach((button) => button.addEventListener('click', async () => {
            const record = academicData.subjects?.[rowIndex(button)];
            if (!record) return;
            const values = await window.EdunexaUI.form({ heading: 'Edit subject', fields: [{ name: 'name', label: 'Subject name', value: record.name }, { name: 'code', label: 'Subject code', value: record.code }, { name: 'maximum_marks', label: 'Maximum marks', value: record.marks, type: 'number', min: 1 }] });
            if (!values) return;
            editAcademicRecord(button, `/api/v1/subjects/${record.id}`, { ...values, maximum_marks: Number(values.maximum_marks) }, 'Subject updated.');
        }));
        document.querySelectorAll('[data-academic-toast="Section options opened"]').forEach((button) => button.addEventListener('click', async () => {
            const record = academicData.sections?.[rowIndex(button)];
            if (!record) return;
            const values = await window.EdunexaUI.form({ heading: 'Edit section', fields: [{ name: 'name', label: 'Section name', value: record.name }, { name: 'room', label: 'Room', value: record.room === 'Not assigned' ? '' : record.room, required: false }, { name: 'capacity', label: 'Section capacity', value: record.capacity, type: 'number', min: 1 }] });
            if (!values) return;
            editAcademicRecord(button, `/api/v1/sections/${record.id}`, { ...values, capacity: Number(values.capacity) }, 'Section updated.');
        }));
        document.querySelectorAll('[data-academic-toast="Allocation editing enabled"]').forEach((button) => button.addEventListener('click', async () => {
            const record = academicData.allocations?.[rowIndex(button)];
            if (!record) return;
            const values = await window.EdunexaUI.form({ heading: 'Edit allocation', fields: [{ name: 'periods_per_week', label: 'Periods per week', value: record.periods.replace(/[^0-9]/g, ''), type: 'number', min: 1 }] });
            if (!values) return;
            editAcademicRecord(button, `/api/v1/teacher-allocations/${record.id}`, { periods_per_week: Number(values.periods_per_week) }, 'Allocation updated.');
        }));
        document.querySelectorAll('[data-academic-toast="Event options opened"]').forEach((button) => button.addEventListener('click', async () => {
            const record = academicData.calendarEvents?.[eventIndex(button)];
            if (!record) return;
            const values = await window.EdunexaUI.form({ heading: 'Edit calendar event', fields: [{ name: 'name', label: 'Event name', value: record.title }] });
            if (!values) return;
            editAcademicRecord(button, `/api/v1/holidays/${record.id}`, values, 'Calendar event updated.');
        }));
        if (academicData.screen === 'classes') addAcademicDelete('table[data-academic-table] tbody tr[data-academic-row]', academicData.classes, '/api/v1/classes', 'class');
        if (academicData.screen === 'sections') addAcademicDelete('table[data-academic-table] tbody tr[data-academic-row]', academicData.sections, '/api/v1/sections', 'section');
        if (academicData.screen === 'subjects') addAcademicDelete('table[data-academic-table] tbody tr[data-academic-row]', academicData.subjects, '/api/v1/subjects', 'subject');
        if (academicData.screen === 'allocation') addAcademicDelete('table[data-academic-table] tbody tr[data-academic-row]', academicData.allocations, '/api/v1/teacher-allocations', 'allocation');

        document.querySelectorAll('.academic-event-list > div:not(.listing-empty)').forEach((item, index) => {
            const record = academicData.calendarEvents?.[index];
            if (!record?.id) return;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'academic-row-action academic-row-action--danger';
            button.textContent = 'Delete';
            button.addEventListener('click', async () => {
                const confirmed = await window.EdunexaUI.confirm({ heading: 'Delete this calendar event?', message: 'This action cannot be undone.', action: 'Delete', danger: true });
                if (!confirmed) return;
                try {
                    await request(`/api/v1/holidays/${record.id}`, 'DELETE');
                    window.location.reload();
                } catch (error) {
                    toast(error.message, 'error');
                }
            });
            item.append(button);
        });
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
                toast(error.message, 'error');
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
                toast('Academic year created.', 'success');
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
                submit.disabled = false;
            }
        });

        document.querySelectorAll('[data-academic-activate]').forEach((button) => button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                await request(`/api/v1/academic-years/${button.dataset.academicActivate}/activate`, 'POST');
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
                button.disabled = false;
            }
        }));

        document.querySelectorAll('[data-academic-close]').forEach((button) => button.addEventListener('click', async () => {
            const confirmed = await window.EdunexaUI.confirm({ heading: 'Close this academic year?', message: 'Closed academic years cannot be reactivated.', action: 'Close year', danger: true });
            if (!confirmed) return;
            button.disabled = true;
            try {
                await request(`/api/v1/academic-years/${button.dataset.academicClose}/close`, 'POST');
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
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
                toast('Academic term created.', 'success');
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
                submit.disabled = false;
            }
        });

        const holidayPanel = document.querySelector('[data-academic-holiday-panel]');
        document.querySelector('[data-open-holiday-form]')?.addEventListener('click', () => {
            if (!holidayPanel) return;
            holidayPanel.hidden = false;
            holidayPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
            holidayPanel.querySelector('[name="name"]')?.focus();
        });
        document.querySelector('[data-academic-close-holiday]')?.addEventListener('click', () => {
            if (holidayPanel) holidayPanel.hidden = true;
        });
        document.querySelector('[data-academic-holiday-create]')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const submit = form.querySelector('[type="submit"]');
            const payload = Object.fromEntries(new FormData(form));
            for (const key of ['academic_year_id', 'branch_id']) {
                if (payload[key] === '') delete payload[key];
                else if (payload[key] !== undefined) payload[key] = Number(payload[key]);
            }
            submit.disabled = true;
            try {
                await request('/api/v1/holidays', 'POST', payload);
                toast('Calendar event created.', 'success');
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
                submit.disabled = false;
            }
        });

        document.querySelector('[data-academic-curriculum-create]')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const submit = form.querySelector('[type="submit"]');
            const payload = Object.fromEntries(new FormData(form));
            const topics = String(payload.topics || '').split(/\r?\n/).map((title, index) => ({ title: title.trim(), sequence: index + 1 })).filter((topic) => topic.title);
            delete payload.topics;
            if (payload.subject_id === '') delete payload.subject_id;
            payload.academic_year_id = Number(payload.academic_year_id);
            payload.academic_class_id = Number(payload.academic_class_id);
            if (topics.length) payload.topics = topics;
            submit.disabled = true;
            try {
                await request('/api/v1/curriculums', 'POST', payload);
                toast('Curriculum saved.', 'success');
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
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
        search?.addEventListener('input', debounce(applyFilters, 180));
        filters.forEach((filter) => filter.addEventListener('change', applyFilters));
        document.querySelector('[data-academic-reset]')?.addEventListener('click', () => {
            if (search) search.value = '';
            filters.forEach((filter) => { filter.value = ''; });
            applyFilters();
        });

        document.querySelectorAll('[data-calendar-view]').forEach((button) => button.addEventListener('click', () => {
            document.querySelectorAll('[data-calendar-view]').forEach((item) => item.classList.toggle('is-active', item === button));
            calendarView = button.dataset.calendarView || 'month';
            renderCalendar();
        }));

        const selectAll = document.querySelector('[data-promotion-select-all]');
        const promotionChecks = [...document.querySelectorAll('[data-promotion-student]')];
        const promotionCount = document.querySelector('[data-promotion-count]');
        const updatePromotionCount = () => { if (promotionCount) promotionCount.textContent = promotionChecks.filter((check) => check.checked).length; };
        selectAll?.addEventListener('change', () => { promotionChecks.filter((check) => !check.disabled).forEach((check) => { check.checked = selectAll.checked; }); updatePromotionCount(); });
        promotionChecks.forEach((check) => check.addEventListener('change', updatePromotionCount));
    })();
