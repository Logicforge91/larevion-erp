import { debounce } from './api-client.js';

(() => {
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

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
    })();
