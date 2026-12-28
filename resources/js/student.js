import { debounce } from './api-client.js';

(() => {
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);
        const escapeHtml = (value) => String(value ?? '').replace(/[&<>'"]/g, (character) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            "'": '&#039;',
            '"': '&quot;',
        }[character]));
        const closeModal = (modal) => {
            modal?.remove();
            document.body.classList.remove('modal-open');
        };
        const generatedModal = ({ eyebrow, title, content, actions = '' }) => {
            const modal = document.createElement('div');
            modal.className = 'ui-modal is-open';
            modal.setAttribute('aria-hidden', 'false');
            modal.innerHTML = `<div class="ui-modal__backdrop" data-generated-modal-close></div><div class="ui-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="generated-modal-title"><div class="ui-modal__header"><div><p class="eyebrow">${escapeHtml(eyebrow)}</p><h2 id="generated-modal-title">${escapeHtml(title)}</h2></div><button class="ui-button ui-button--icon" type="button" data-generated-modal-close aria-label="Close dialog"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"></use></svg></button></div><div class="modal-copy">${content}</div>${actions ? `<div class="ui-modal__actions">${actions}</div>` : ''}</div>`;
            document.body.appendChild(modal);
            document.body.classList.add('modal-open');
            modal.querySelectorAll('[data-generated-modal-close]').forEach((element) => element.addEventListener('click', () => closeModal(modal)));
            modal.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') closeModal(modal);
            });
            modal.tabIndex = -1;
            modal.focus();
            return modal;
        };

        const search = document.querySelector('[data-student-search]');
        const filters = [...document.querySelectorAll('[data-student-filter]')];
        const rows = [...document.querySelectorAll('[data-student-row]')];
        const visibleCount = document.querySelector('[data-student-visible-count]');
        const footerCount = document.querySelector('[data-student-footer-count]');
        const empty = document.querySelector('[data-student-empty]');
        const applyFilters = () => {
            if (!rows.length) return;
            const query = (search?.value || '').trim().toLowerCase();
            let visible = 0;
            rows.forEach((row) => {
                const matchesSearch = !query || row.dataset.search.includes(query);
                const matchesFilters = filters.every((filter) => !filter.value || row.dataset[filter.dataset.studentFilter] === filter.value.toLowerCase());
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
        document.querySelector('[data-student-apply]')?.addEventListener('click', applyFilters);
        document.querySelector('[data-student-reset]')?.addEventListener('click', () => {
            if (search) search.value = '';
            filters.forEach((filter) => { filter.value = ''; });
            applyFilters();
        });
        document.querySelector('[data-student-export]')?.addEventListener('click', () => {
            const visibleRows = rows.filter((row) => !row.hidden);
            const isGuardianList = document.querySelector('h1')?.textContent?.trim() === 'Guardians';
            const csvRows = [[isGuardianList ? 'Guardian' : 'Student', isGuardianList ? 'Contact' : 'Admission number', 'Class', 'Status'], ...visibleRows.map((row) => {
                const cells = row.querySelectorAll('td');
                const student = cells[0]?.querySelector('strong')?.textContent?.trim() || '';
                const admissionNumber = cells[0]?.querySelector('small')?.textContent?.trim() || '';
                const className = cells[1]?.textContent?.trim() || '';
                const status = cells[3]?.textContent?.trim() || '';

                return [student, admissionNumber, className, status];
            })];
            const escapeCsv = (value) => `"${String(value).replaceAll('"', '""')}"`;
            const blob = new Blob([csvRows.map((row) => row.map(escapeCsv).join(',')).join('\n')], { type: 'text/csv;charset=utf-8' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = isGuardianList ? 'guardians.csv' : 'students.csv';
            link.click();
            URL.revokeObjectURL(link.href);
            toast(`${visibleRows.length} ${isGuardianList ? 'guardians' : 'students'} exported`, 'success');
        });

        const activateTab = (key) => {
            document.querySelectorAll('[data-student-tab]').forEach((tab) => {
                const active = tab.dataset.studentTab === key;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            document.querySelectorAll('[data-student-panel]').forEach((panel) => panel.classList.toggle('is-active', panel.dataset.studentPanel === key));
        };
        document.querySelectorAll('[data-student-tab]').forEach((tab) => tab.addEventListener('click', () => activateTab(tab.dataset.studentTab)));
        document.querySelectorAll('[data-student-tab-link]').forEach((link) => link.addEventListener('click', () => activateTab(link.dataset.studentTabLink)));
        document.querySelector('[data-print-student]')?.addEventListener('click', () => window.print());
        const studentData = window.studentManagementData || {};
        const editStudent = async (button) => {
            if (!studentData.id || !studentData.schoolId) {
                toast('This student record is not available for editing.', 'error');
                return;
            }

            const values = await window.EdunexaUI?.form({
                heading: 'Edit student',
                fields: [
                    { name: 'first_name', label: 'First name', value: studentData.firstName, required: true },
                    { name: 'last_name', label: 'Last name', value: studentData.lastName },
                    { name: 'date_of_birth', label: 'Date of birth', value: studentData.dateOfBirth, type: 'date' },
                    { name: 'gender', label: 'Gender', value: studentData.gender },
                    { name: 'blood_group', label: 'Blood group', value: studentData.bloodGroup },
                    { name: 'guardian_name', label: 'Guardian name', value: studentData.guardianName },
                    { name: 'guardian_phone', label: 'Guardian phone', value: studentData.guardianPhone },
                    { name: 'guardian_email', label: 'Guardian email', value: studentData.guardianEmail, type: 'email' },
                ],
            });
            if (!values) return;

            button.disabled = true;
            try {
                const response = await fetch('/api/v1/schools/' + studentData.schoolId + '/students/' + studentData.id, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                    body: JSON.stringify(values),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(payload.message || 'Student update failed.');
                toast('Student updated successfully.', 'success');
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                toast(error.message, 'error');
                button.disabled = false;
            }
        };
        document.querySelectorAll('[data-edit-student]').forEach((button) => button.addEventListener('click', () => editStudent(button)));

        const submitGuardian = (action, method, values) => {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = action;
            form.hidden = true;
            const fields = { ...values, _token: document.querySelector('meta[name="csrf-token"]')?.content ?? '' };
            if (method !== 'POST') fields._method = method;
            Object.entries(fields).forEach(([name, value]) => {
                const input = document.createElement('input');
                input.name = name;
                input.value = value ?? '';
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
        };
        const guardianForm = async (button, editing = false) => {
            const values = await window.EdunexaUI?.form({
                heading: editing ? 'Edit guardian' : 'Add guardian',
                fields: [
                    { name: 'name', label: 'Full name', value: button.dataset.guardianName || '', required: true },
                    { name: 'relationship', label: 'Relationship', value: button.dataset.guardianRelationship || '', placeholder: 'Parent, guardian, etc.' },
                    { name: 'phone', label: 'Phone', value: button.dataset.guardianPhone || '', type: 'tel' },
                    { name: 'email', label: 'Email', value: button.dataset.guardianEmail || '', type: 'email' },
                ],
            });
            if (!values) return;
            button.disabled = true;
            submitGuardian(button.dataset.guardianUrl, editing ? 'PATCH' : 'POST', values);
        };
        document.querySelectorAll('[data-add-guardian]').forEach((button) => button.addEventListener('click', () => guardianForm(button)));
        document.querySelectorAll('[data-edit-guardian]').forEach((button) => button.addEventListener('click', () => guardianForm(button, true)));

        const guardianCreateModal = document.querySelector('[data-guardian-create-modal]');
        const guardianCreateForm = document.querySelector('[data-guardian-create-form]');
        const guardianStudentSelect = guardianCreateForm?.querySelector('[data-guardian-student]');
        if (guardianCreateForm && guardianStudentSelect) {
            guardianCreateForm.dataset.routeTemplate = guardianCreateForm.action;
            const updateGuardianAction = () => {
                const admissionNumber = guardianStudentSelect.value;
                guardianCreateForm.action = guardianCreateForm.dataset.routeTemplate.replace('__ADMISSION__', encodeURIComponent(admissionNumber));
            };
            guardianStudentSelect.addEventListener('change', updateGuardianAction);
            guardianCreateForm.addEventListener('submit', (event) => {
                if (!guardianStudentSelect.value) {
                    event.preventDefault();
                    toast('Select a student before saving the guardian.', 'error');
                    guardianStudentSelect.focus();
                    return;
                }
                updateGuardianAction();
            });
        }
        const openGuardianCreateModal = () => {
            if (!guardianCreateModal) return;
            guardianCreateModal.hidden = false;
            guardianCreateModal.classList.add('is-open');
            guardianCreateModal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('modal-open');
            guardianCreateModal.querySelector('[name="name"]')?.focus();
        };
        const closeGuardianCreateModal = () => {
            if (!guardianCreateModal) return;
            guardianCreateModal.classList.remove('is-open');
            guardianCreateModal.setAttribute('aria-hidden', 'true');
            guardianCreateModal.hidden = true;
            document.body.classList.remove('modal-open');
        };
        document.querySelector('[data-guardian-new]')?.addEventListener('click', openGuardianCreateModal);
        guardianCreateModal?.querySelectorAll('[data-guardian-modal-close]').forEach((element) => element.addEventListener('click', closeGuardianCreateModal));

        document.querySelectorAll('[data-guardian-view]').forEach((button) => button.addEventListener('click', () => {
            generatedModal({
                eyebrow: 'Guardian record',
                title: button.dataset.guardianName || 'Guardian details',
                content: `<div class="ui-stack"><div><strong>Contact</strong><p>${escapeHtml(button.dataset.guardianReference || 'No contact recorded')}</p></div><div><strong>Linked students</strong><p>${escapeHtml(button.dataset.guardianStudents || 'No linked students')}</p></div><div><strong>Class / group</strong><p>${escapeHtml(button.dataset.guardianGroup || 'Current scope')}</p></div><div><strong>Status</strong><p>${escapeHtml(button.dataset.guardianStatus || 'Unknown')} · Updated ${escapeHtml(button.dataset.guardianUpdated || '—')}</p></div></div>`,
                actions: '<button class="ui-button ui-button--outline" type="button" data-generated-modal-close>Close</button>',
            });
        }));

        document.querySelectorAll('[data-view-loan]').forEach((button) => button.addEventListener('click', () => {
            generatedModal({
                eyebrow: 'Library loan',
                title: button.dataset.loanTitle || 'Loan details',
                content: `<div class="ui-stack"><div><strong>Accession number</strong><p>${escapeHtml(button.dataset.loanAccession || '—')}</p></div><div><strong>Issued</strong><p>${escapeHtml(button.dataset.loanIssued || '—')}</p></div><div><strong>Due</strong><p>${escapeHtml(button.dataset.loanDue || '—')}</p></div><div><strong>Status</strong><p>${escapeHtml(button.dataset.loanStatus || '—')}</p></div><div><strong>Outstanding fine</strong><p>${escapeHtml(button.dataset.loanFine || '—')}</p></div><div><strong>Notes</strong><p>${escapeHtml(button.dataset.loanNotes || 'No loan notes recorded.')}</p></div></div>`,
                actions: '<button class="ui-button ui-button--outline" type="button" data-generated-modal-close>Close</button>',
            });
        }));

        document.querySelector('[data-student-more]')?.addEventListener('click', (button) => {
            const trigger = button.currentTarget;
            const editAction = '<button class="ui-button ui-button--outline" type="button" data-more-edit>Edit student</button>';
            const modal = generatedModal({
                eyebrow: 'Student profile',
                title: 'More actions',
                content: `<div class="ui-stack"><button class="ui-button ui-button--outline" type="button" data-more-print>Print profile</button><a class="ui-button ui-button--outline" href="${escapeHtml(trigger.dataset.studentReportCardUrl)}">Download report card</a><a class="ui-button ui-button--outline" href="${escapeHtml(trigger.dataset.studentActivityUrl)}">Export activity</a><a class="ui-button ui-button--outline" href="${escapeHtml(trigger.dataset.studentTimetableUrl)}">View timetable</a><a class="ui-button ui-button--outline" href="${escapeHtml(trigger.dataset.studentProfileUrl)}">Open profile</a></div>`,
                actions: `${editAction}<button class="ui-button ui-button--primary" type="button" data-generated-modal-close>Done</button>`,
            });
            modal?.querySelector('[data-more-edit]')?.addEventListener('click', () => {
                closeModal(modal);
                document.querySelector('[data-edit-student]')?.click();
            });
            modal?.querySelector('[data-more-print]')?.addEventListener('click', () => {
                closeModal(modal);
                window.print();
            });
        });

        document.querySelectorAll('[data-mobile-menu]').forEach((button) => button.addEventListener('click', () => {
            generatedModal({
                eyebrow: 'EduNexa navigation',
                title: 'Mobile menu',
                content: `<nav class="ui-stack" aria-label="Mobile navigation"><a class="ui-button ui-button--outline" href="${escapeHtml(button.closest('.figma-mobile-screen')?.querySelector('nav a')?.href || '#')}">Home</a><a class="ui-button ui-button--outline" href="${escapeHtml(document.querySelector('[data-mobile-students-url]')?.dataset.mobileStudentsUrl || '/students')}">Students</a><a class="ui-button ui-button--outline" href="${escapeHtml(document.querySelector('[data-mobile-guardians-url]')?.dataset.mobileGuardiansUrl || '/guardians')}">Guardians</a><a class="ui-button ui-button--outline" href="${escapeHtml(document.querySelector('[data-mobile-alerts-url]')?.dataset.mobileAlertsUrl || '/account/notifications')}">Alerts</a><a class="ui-button ui-button--outline" href="${escapeHtml(document.querySelector('[data-mobile-profile-url]')?.dataset.mobileProfileUrl || '/account/profile')}">Profile</a></nav>`,
                actions: '<button class="ui-button ui-button--primary" type="button" data-generated-modal-close>Close</button>',
            });
        }));
        document.querySelectorAll('[data-mobile-profile]').forEach((button) => button.addEventListener('click', () => {
            if (button.dataset.mobileProfileUrl) window.location.assign(button.dataset.mobileProfileUrl);
        }));
    })();
