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
        let attendanceSessionId = null;

        const attendanceRequest = async (path, method = 'POST', payload = null) => {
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
                throw new Error(errors || result.message || 'Attendance could not be saved.');
            }
            return result.data;
        };

        const saveAttendance = async () => {
            const className = document.querySelector('#attendance-class')?.value;
            const section = document.querySelector('#attendance-section')?.value || '';
            const visibleRows = rows.filter((row) => !row.hidden && (!className || row.dataset.className === className) && (!section || row.dataset.section === section));
            if (!className || className === 'No class selected') throw new Error('Choose a class before saving attendance.');
            const classSections = new Set(rows.filter((row) => row.dataset.className === className).map((row) => row.dataset.section));
            if (classSections.size > 1 && !section) throw new Error('Choose a section before saving attendance.');
            if (!visibleRows.length) throw new Error('There are no students in the selected class and section.');

            const statusMap = { Present: 'PRESENT', Absent: 'ABSENT', Leave: 'ON_LEAVE', 'Not marked': 'NOT_MARKED' };
            const period = document.querySelector('[data-attendance-period]')?.value || 'Full day';
            const result = await attendanceRequest('/api/v1/attendance/students/bulk', 'POST', {
                date: document.querySelector('[data-attendance-date]')?.value,
                class_name: className,
                section,
                period: period.toLowerCase().replaceAll(' ', '-'),
                records: visibleRows.map((row) => ({
                    student_id: Number(row.dataset.studentId),
                    status: statusMap[row.dataset.status] || 'NOT_MARKED',
                    remarks: row.querySelector('[data-attendance-remark]')?.value || document.querySelector('[data-attendance-global-remark]')?.value || null,
                })),
            });
            attendanceSessionId = result.session.id;
            return result;
        };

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
            if (lastSaved) lastSaved.textContent = 'Saved just now';
        };
        saveButton?.addEventListener('click', async () => {
            saveButton.disabled = true;
            try {
                await saveAttendance();
                setWorkflow('Draft');
                toast('Attendance draft saved.');
            } catch (error) {
                toast(error.message);
            } finally {
                saveButton.disabled = false;
            }
        });
        submitButton?.addEventListener('click', async () => {
            submitButton.disabled = true;
            try {
                await saveAttendance();
                await attendanceRequest(`/api/v1/attendance/sessions/${attendanceSessionId}/submit`);
                setWorkflow('Submitted');
                toast('Attendance submitted for approval.');
            } catch (error) {
                toast(error.message);
            } finally {
                submitButton.disabled = false;
            }
        });
        approveButton?.addEventListener('click', async () => {
            if (!attendanceSessionId) {
                toast('Save this attendance session before approving it.');
                return;
            }
            approveButton.disabled = true;
            try {
                await attendanceRequest(`/api/v1/attendance/sessions/${attendanceSessionId}/approve`);
                setWorkflow('Approved');
                toast('Attendance approved.');
            } catch (error) {
                toast(error.message);
            } finally {
                approveButton.disabled = false;
            }
        });

        const classSelect = document.querySelector('#attendance-class');
        const sectionSelect = document.querySelector('#attendance-section');
        const filterAttendanceStudents = () => {
            const selectedClass = classSelect?.value;
            const selectedSection = sectionSelect?.value;
            rows.forEach((row) => {
                row.hidden = Boolean(selectedClass && row.dataset.className !== selectedClass) || Boolean(selectedSection && row.dataset.section !== selectedSection);
            });
        };
        classSelect?.addEventListener('change', filterAttendanceStudents);
        sectionSelect?.addEventListener('change', filterAttendanceStudents);
        if (classSelect && !classSelect.value) {
            const firstStudent = rows.find((row) => row.dataset.className);
            if (firstStudent) classSelect.value = firstStudent.dataset.className;
        }
        if (sectionSelect && !sectionSelect.value) {
            const firstSection = rows.find((row) => row.dataset.className === classSelect?.value)?.dataset.section;
            if (firstSection) sectionSelect.value = firstSection;
        }
        filterAttendanceStudents();
        const loadAttendanceSession = async () => {
            if (!classSelect?.value || !document.querySelector('[data-attendance-date]')?.value) return;
            const parameters = new URLSearchParams({
                date: document.querySelector('[data-attendance-date]').value,
                class_name: classSelect.value,
                section: sectionSelect?.value || '',
                period: (document.querySelector('[data-attendance-period]')?.value || 'Full day').toLowerCase().replaceAll(' ', '-'),
            });
            try {
                const records = await attendanceRequest(`/api/v1/attendance/students?${parameters}`, 'GET');
                records.forEach((record) => {
                    const row = rows.find((item) => Number(item.dataset.studentId) === Number(record.student_id));
                    const label = { PRESENT: 'Present', ABSENT: 'Absent', LATE: 'Present', ON_LEAVE: 'Leave', HALF_DAY: 'Present', NOT_MARKED: 'Not marked' }[record.status];
                    if (row && label) setStatus(row, label);
                    if (row && record.remarks) row.querySelector('[data-attendance-remark]').value = record.remarks;
                    if (record.session?.id) attendanceSessionId = record.session.id;
                });
                const status = records[0]?.session?.workflow_status;
                if (status === 'submitted') setWorkflow('Submitted');
                if (status === 'approved') setWorkflow('Approved');
            } catch {
                // The grid remains usable if a viewer cannot access saved attendance history.
            }
        };
        loadAttendanceSession();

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
