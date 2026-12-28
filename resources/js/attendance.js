import { debounce } from './api-client.js';

(() => {
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);
        const rows = [...document.querySelectorAll('[data-attendance-row]')];
        const workflowStatus = document.querySelector('[data-workflow-status]');
        const approvalBadge = document.querySelector('[data-approval-badge]');
        const lastSaved = document.querySelector('[data-last-saved]');
        const saveButton = document.querySelector('[data-save-attendance]');
        const submitButton = document.querySelector('[data-submit-attendance]');
        const approveButton = document.querySelector('[data-approve-attendance]');
        const notificationPreview = document.querySelector('[data-parent-notification-preview]');
        const notificationEmpty = notificationPreview?.querySelector('[data-parent-notification-empty]');
        const notificationList = notificationPreview?.querySelector('[data-parent-notification-list]');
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
            const result = await window.EdunexaUI.readApiResponse(response, 'Attendance could not be saved.');
            return result.data;
        };

        const responseRows = (payload) => {
            if (Array.isArray(payload)) return payload;
            if (Array.isArray(payload?.data)) return payload.data;
            return [];
        };

        const escapeHtml = (value) => String(value ?? '—')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');

        const downloadAttendanceCsv = (filename, rows) => {
            if (!rows.length) {
                toast('There is no attendance data to export.', 'warning');
                return;
            }
            const columns = [...new Set(rows.flatMap((row) => Object.keys(row)))];
            const csv = [columns, ...rows.map((row) => columns.map((column) => row[column] ?? ''))]
                .map((row) => row.map((value) => '"' + String(value).replaceAll('"', '""') + '"').join(','))
                .join('\n');
            const link = document.createElement('a');
            link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
            link.download = filename;
            link.click();
            URL.revokeObjectURL(link.href);
        };

        const currentAttendanceDate = () => document.querySelector('[data-attendance-date]')?.value
            || document.querySelector('#daily-date')?.value
            || new URL(window.location.href).searchParams.get('date')
            || new Date().toISOString().slice(0, 10);

        const openNotificationDetails = async (button) => {
            const notificationId = button.dataset.notificationId;
            if (!notificationId) throw new Error('This notification no longer has a detail record.');
            const modal = document.createElement('div');
            modal.className = 'timetable-modal';
            modal.innerHTML = '<div class="timetable-modal-backdrop" data-close-attendance-detail></div><section class="timetable-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="attendance-detail-title"><div class="timetable-modal-heading"><div><span>Attendance management</span><h2 id="attendance-detail-title">Notification details</h2><span>Delivery and attendance context from the notification log.</span></div><button type="button" data-close-attendance-detail aria-label="Close">×</button></div><div class="timetable-modal-body" data-attendance-detail-body>Loading notification details…</div></section>';
            const close = () => modal.remove();
            modal.querySelectorAll('[data-close-attendance-detail]').forEach((closeButton) => closeButton.addEventListener('click', close));
            document.body.appendChild(modal);
            try {
                const notification = await attendanceRequest(`/api/v1/attendance/notification-logs/${notificationId}`, 'GET');
                const attendance = notification.attendance ?? {};
                const student = attendance.student?.full_name
                    || [attendance.student?.first_name, attendance.student?.last_name].filter(Boolean).join(' ')
                    || 'Student attendance record';
                const sessionDate = attendance.session?.session_date ?? '—';
                modal.querySelector('[data-attendance-detail-body]').innerHTML = `<div class="finance-detail-list"><div class="finance-detail-row"><strong>Recipient</strong><span>${escapeHtml(notification.recipient)}</span></div><div class="finance-detail-row"><strong>Channel</strong><span>${escapeHtml(notification.channel)}</span></div><div class="finance-detail-row"><strong>Status</strong><span>${escapeHtml(notification.status)}</span></div><div class="finance-detail-row"><strong>Sent at</strong><span>${escapeHtml(notification.sent_at ?? 'Not sent')}</span></div><div class="finance-detail-row"><strong>Failure reason</strong><span>${escapeHtml(notification.failure_reason ?? '—')}</span></div><div class="finance-detail-row"><strong>Student</strong><span>${escapeHtml(student)}</span></div><div class="finance-detail-row"><strong>Attendance date</strong><span>${escapeHtml(sessionDate)}</span></div></div>`;
            } catch (error) {
                modal.querySelector('[data-attendance-detail-body]').innerHTML = `<p class="form-error">${escapeHtml(error.message)}</p>`;
            }
        };

        const openAttendanceHistory = () => {
            const studentRows = rows.map((row) => ({
                id: row.dataset.studentId,
                name: row.querySelector('.attendance-student strong')?.textContent?.trim() || `Student ${row.dataset.studentId}`,
                className: row.dataset.className || '',
                section: row.dataset.section || '',
                hidden: row.hidden,
            })).filter((student) => student.id);
            if (!studentRows.length) {
                toast('No students are available for attendance history.', 'warning');
                return;
            }
            const attendanceDate = currentAttendanceDate();
            const from = attendanceDate.slice(0, 8) + '01';
            const selectedStudentId = studentRows.find((student) => !student.hidden)?.id ?? studentRows[0].id;
            const modal = document.createElement('div');
            modal.className = 'timetable-modal';
            modal.innerHTML = `<div class="timetable-modal-backdrop" data-close-attendance-history></div><section class="timetable-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="attendance-history-title"><div class="timetable-modal-heading"><div><span>Attendance management</span><h2 id="attendance-history-title">Attendance history</h2><span>Review the selected student’s saved records for a date range.</span></div><button type="button" data-close-attendance-history aria-label="Close">×</button></div><form data-attendance-history-form><label class="timetable-modal-field"><span>Student</span><select name="student_id" required>${studentRows.map((student) => `<option value="${escapeHtml(student.id)}" ${student.id === selectedStudentId ? 'selected' : ''}>${escapeHtml(student.name)} · ${escapeHtml(student.className)} ${escapeHtml(student.section)}</option>`).join('')}</select></label><div class="attendance-toolbar-card"><label class="timetable-modal-field"><span>From</span><input name="from" type="date" value="${from}" required></label><label class="timetable-modal-field"><span>To</span><input name="to" type="date" value="${attendanceDate}" required></label></div><div class="timetable-modal-actions"><button class="ui-button ui-button--quiet" type="button" data-close-attendance-history>Cancel</button><button class="ui-button ui-button--primary" type="submit">Load history</button></div></form><div class="timetable-modal-body" data-attendance-history-results hidden></div></section>`;
            const close = () => modal.remove();
            modal.querySelectorAll('[data-close-attendance-history]').forEach((closeButton) => closeButton.addEventListener('click', close));
            modal.querySelector('form').addEventListener('submit', async (event) => {
                event.preventDefault();
                const form = event.currentTarget;
                const submit = form.querySelector('[type="submit"]');
                const results = modal.querySelector('[data-attendance-history-results]');
                if (form.elements.to.value < form.elements.from.value) {
                    toast('The end date must be on or after the start date.', 'warning');
                    return;
                }
                submit.disabled = true;
                results.hidden = false;
                results.textContent = 'Loading attendance history…';
                try {
                    const query = new URLSearchParams({ from: form.elements.from.value, to: form.elements.to.value });
                    const payload = await attendanceRequest(`/api/v1/attendance/students/${form.elements.student_id.value}/history?${query}`, 'GET');
                    const records = payload.records ?? [];
                    const present = records.filter((record) => ['PRESENT', 'LATE', 'HALF_DAY'].includes(record.status)).length;
                    const absent = records.filter((record) => record.status === 'ABSENT').length;
                    const leave = records.filter((record) => record.status === 'ON_LEAVE').length;
                    const rowsMarkup = records.map((record) => `<tr><td>${escapeHtml(record.date)}</td><td>${escapeHtml(record.period || 'Full day')}</td><td>${escapeHtml(record.status)}</td><td>${escapeHtml(record.remarks)}</td><td>${escapeHtml(record.workflow_status || record.approval_status)}</td></tr>`).join('');
                    results.innerHTML = `<div class="attendance-summary-grid attendance-summary-grid--daily"><article class="is-present"><strong>${present}</strong><small>Present / late</small></article><article class="is-absent"><strong>${absent}</strong><small>Absent</small></article><article class="is-leave"><strong>${leave}</strong><small>Leave</small></article></div><div class="attendance-table-wrap"><table class="data-table attendance-extra-table"><thead><tr><th>Date</th><th>Period</th><th>Status</th><th>Remarks</th><th>Workflow</th></tr></thead><tbody>${rowsMarkup || '<tr><td colspan="5">No attendance records found for this range.</td></tr>'}</tbody></table></div>`;
                } catch (error) {
                    results.innerHTML = `<p class="form-error">${escapeHtml(error.message)}</p>`;
                } finally {
                    submit.disabled = false;
                }
            });
            document.body.appendChild(modal);
        };

        const exportAttendanceReport = async () => {
            const screen = window.location.pathname.split('/').pop();
            const date = currentAttendanceDate();
            const endpoint = screen === 'corrections'
                ? '/api/v1/attendance/corrections'
                : screen === 'notification-history'
                    ? '/api/v1/attendance/notification-logs'
                    : screen === 'leave-approvals'
                        ? '/api/v1/attendance/leaves'
                        : screen === 'monthly' || screen === 'reports'
                ? '/api/v1/attendance/reports/monthly?month=' + date.slice(0, 7)
                : screen === 'staff'
                    ? '/api/v1/attendance/employees?date=' + date
                    : '/api/v1/attendance/reports/daily?date=' + date;
            const payload = await attendanceRequest(endpoint, 'GET');
            let rows = Array.isArray(payload)
                ? payload
                : Array.isArray(payload?.students)
                    ? payload.students
                    : Array.isArray(payload?.records)
                        ? payload.records
                        : Array.isArray(payload?.employees)
                            ? payload.employees
                            : responseRows(payload);
            if (!rows.length && payload && !Array.isArray(payload)) rows = [payload];
            if (screen === 'staff') {
                rows = rows.map((record) => ({
                    employee: record.employee?.name ?? record.employee_name ?? '—',
                    date: record.session?.session_date ?? date,
                    status: record.status ?? '—',
                    arrival_time: record.arrival_time ?? '—',
                    departure_time: record.departure_time ?? '—',
                    remarks: record.remarks ?? '—',
                }));
            }
            downloadAttendanceCsv('attendance-' + screen + '-' + date + '.csv', rows);
            toast('Attendance report downloaded.', 'success');
        };

        const sendAttendanceReminders = async (button) => {
            button.disabled = true;
            try {
                const result = await attendanceRequest('/api/v1/attendance/reminders', 'POST', { date: currentAttendanceDate() });
                toast((result.queued ?? 0) + ' absence reminder(s) queued.', 'success');
            } catch (error) {
                toast(error.message, 'error');
            } finally {
                button.disabled = false;
            }
        };

        const openNotificationComposer = () => {
            const modal = document.createElement('div');
            modal.className = 'timetable-modal';
            modal.innerHTML = '<div class="timetable-modal-backdrop" data-close-notification></div><section class="timetable-modal-dialog" role="dialog" aria-modal="true"><div class="timetable-modal-heading"><div><span>Attendance management</span><h2>Send parent notification</h2><span>Only authorised guardians with attendance notices enabled will receive it.</span></div><button type="button" data-close-notification aria-label="Close">×</button></div><form data-notification-form><label class="timetable-modal-field"><span>Title</span><input name="title" maxlength="180" required value="Attendance update"></label><label class="timetable-modal-field"><span>Message</span><textarea name="message" rows="5" maxlength="2000" required></textarea></label><div class="timetable-modal-actions"><button class="ui-button ui-button--quiet" type="button" data-close-notification>Cancel</button><button class="ui-button ui-button--primary" type="submit">Send notification</button></div></form></section>';
            const close = () => modal.remove();
            modal.querySelectorAll('[data-close-notification]').forEach((button) => button.addEventListener('click', close));
            modal.querySelector('form').addEventListener('submit', async (event) => {
                event.preventDefault();
                const form = event.currentTarget;
                const submit = form.querySelector('[type="submit"]');
                submit.disabled = true;
                try {
                    const result = await attendanceRequest('/api/v1/attendance/notifications', 'POST', Object.fromEntries(new FormData(form)));
                    close();
                    toast((result.recipients ?? 0) + ' parent notification(s) queued.', 'success');
                } catch (error) {
                    toast(error.message, 'error');
                    submit.disabled = false;
                }
            });
            document.body.appendChild(modal);
        };

        const shiftAttendanceMonth = (direction) => {
            const date = new Date(currentAttendanceDate().slice(0, 7) + '-01T00:00:00');
            date.setMonth(date.getMonth() + direction);
            const next = date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-01';
            const url = new URL(window.location.href);
            url.searchParams.set('date', next);
            window.location.assign(url.toString());
        };

        const handleAttendanceToast = async (button) => {
            const message = (button.dataset.attendanceToast ?? '').toLowerCase();
            if (message.includes('reminder')) {
                await sendAttendanceReminders(button);
                return;
            }
            if (message.includes('notification composer')) {
                openNotificationComposer();
                return;
            }
            if (message.includes('notification details')) {
                await openNotificationDetails(button);
                return;
            }
            if (message.includes('attendance history')) {
                openAttendanceHistory();
                return;
            }
            if (message.includes('refresh')) {
                window.location.reload();
                return;
            }
            if (message.includes('scheduled')) {
                window.location.assign('/reports/export?screen=attendance-reports#schedule-report');
                return;
            }
            if (message.includes('export') || message.includes('report')) {
                button.disabled = true;
                try {
                    await exportAttendanceReport();
                } catch (error) {
                    toast(error.message, 'error');
                } finally {
                    button.disabled = false;
                }
                return;
            }
            if (message.includes('previous month')) {
                shiftAttendanceMonth(-1);
                return;
            }
            if (message.includes('next month')) {
                shiftAttendanceMonth(1);
                return;
            }
            if (/^\d{1,2} attendance details/.test(message)) {
                const day = message.match(/^\d{1,2}/)[0].padStart(2, '0');
                window.location.assign('/attendance/daily?date=' + currentAttendanceDate().slice(0, 7) + '-' + day);
                return;
            }
            toast(button.dataset.attendanceToast);
        };

        const saveAttendance = async () => {
            const className = document.querySelector('#attendance-class')?.value;
            const section = document.querySelector('#attendance-section')?.value || '';
            const visibleRows = rows.filter((row) => !row.hidden && (!className || row.dataset.className === className) && (!section || row.dataset.section === section));
            if (!className || className === 'No class selected') throw new Error('Choose a class before saving attendance.');
            const classSections = new Set(rows.filter((row) => row.dataset.className === className).map((row) => row.dataset.section));
            if (classSections.size > 1 && !section) throw new Error('Choose a section before saving attendance.');
            if (!visibleRows.length) throw new Error('There are no students in the selected class and section.');

            const statusMap = { Present: 'PRESENT', Late: 'LATE', Absent: 'ABSENT', Leave: 'ON_LEAVE', 'Not marked': 'NOT_MARKED' };
            const period = document.querySelector('[data-attendance-period]')?.value || 'full-day';
            const result = await attendanceRequest('/api/v1/attendance/students/bulk', 'POST', {
                date: document.querySelector('[data-attendance-date]')?.value,
                branch_id: Number(document.querySelector('#attendance-branch')?.value) || null,
                class_name: className,
                section,
                period: period.toLowerCase().replaceAll(' ', '-'),
                subject_id: Number(document.querySelector('[data-attendance-subject]')?.value) || null,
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
            const visibleRows = rows.filter((row) => !row.hidden);
            ['Present', 'Absent', 'Leave'].forEach((status) => {
                const count = visibleRows.filter((row) => row.dataset.status === status).length;
                const node = document.querySelector(`[data-summary-count="${status}"]`);
                if (node) node.textContent = count;
            });
        };
        const updateNotificationPreview = () => {
            if (!notificationPreview || !notificationEmpty || !notificationList) return;
            const absentStudents = rows
                .filter((row) => row.dataset.status === 'Absent' && !row.hidden)
                .map((row) => row.querySelector('.attendance-student strong')?.textContent?.trim())
                .filter(Boolean);
            notificationList.replaceChildren(...absentStudents.map((name) => {
                const item = document.createElement('li');
                item.textContent = `${name} has been marked absent today.`;
                return item;
            }));
            notificationEmpty.hidden = absentStudents.length > 0;
            notificationList.hidden = absentStudents.length === 0;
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
            updateNotificationPreview();
        };
        rows.forEach((row) => row.querySelectorAll('[data-attendance-status]').forEach((button) => button.addEventListener('click', () => setStatus(row, button.dataset.attendanceStatus))));
        document.querySelector('[data-mark-all-present]')?.addEventListener('click', () => { rows.filter((row) => !row.hidden).forEach((row) => setStatus(row, 'Present')); toast('All students marked present'); });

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
                toast('Attendance draft saved.', 'success');
            } catch (error) {
                toast(error.message, 'error');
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
                toast('Attendance submitted for approval.', 'success');
            } catch (error) {
                toast(error.message, 'error');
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
                toast('Attendance approved.', 'success');
            } catch (error) {
                toast(error.message, 'error');
            } finally {
                approveButton.disabled = false;
            }
        });

        const classSelect = document.querySelector('#attendance-class');
        const sectionSelect = document.querySelector('#attendance-section');
        const filterAttendanceStudents = () => {
            const selectedClass = classSelect?.value;
            const selectedSection = sectionSelect?.value;
            const selectedBranch = document.querySelector('#attendance-branch')?.value;
            rows.forEach((row) => {
                row.hidden = Boolean(selectedClass && row.dataset.className !== selectedClass)
                    || Boolean(selectedSection && row.dataset.section !== selectedSection)
                    || Boolean(selectedBranch && row.dataset.branchId !== selectedBranch);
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
        updateNotificationPreview();
        const loadAttendanceSession = async () => {
            if (!classSelect?.value || !document.querySelector('[data-attendance-date]')?.value) return;
            const parameters = new URLSearchParams({
                date: document.querySelector('[data-attendance-date]').value,
                class_name: classSelect.value,
                section: sectionSelect?.value || '',
                period: (document.querySelector('[data-attendance-period]')?.value || 'full-day').toLowerCase().replaceAll(' ', '-'),
                subject_id: document.querySelector('[data-attendance-subject]')?.value || '',
                branch_id: document.querySelector('#attendance-branch')?.value || '',
            });
            try {
                const response = await attendanceRequest(`/api/v1/attendance/students?${parameters}`, 'GET');
                const records = Array.isArray(response) ? response : (response?.data ?? []);
                records.forEach((record) => {
                    const row = rows.find((item) => Number(item.dataset.studentId) === Number(record.student_id));
                    const label = { PRESENT: 'Present', ABSENT: 'Absent', LATE: 'Late', ON_LEAVE: 'Leave', HALF_DAY: 'Present', NOT_MARKED: 'Not marked' }[record.status];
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
        const contextControls = [
            document.querySelector('[data-attendance-date]'),
            classSelect,
            sectionSelect,
            document.querySelector('[data-attendance-period]'),
            document.querySelector('[data-attendance-subject]'),
            document.querySelector('#attendance-branch'),
        ].filter(Boolean);
        contextControls.forEach((control) => control.addEventListener('change', () => {
            const query = new URLSearchParams({
                date: document.querySelector('[data-attendance-date]')?.value || '',
                class_name: classSelect?.value || '',
                section: sectionSelect?.value || '',
                period: document.querySelector('[data-attendance-period]')?.value || 'full-day',
                subject_id: document.querySelector('[data-attendance-subject]')?.value || '',
                branch_id: document.querySelector('#attendance-branch')?.value || '',
            });
            window.location.assign(`${window.location.pathname}?${query}`);
        }));
        loadAttendanceSession();

        document.querySelectorAll('[data-attendance-action]').forEach((button) => button.addEventListener('click', async () => {
            const action = button.dataset.attendanceAction;
            const id = button.dataset.attendanceId;
            const decision = button.dataset.attendanceDecision;
            if (!action || !id || !decision) return;
            button.disabled = true;
            try {
                const endpoint = action === 'correction'
                    ? `/api/v1/attendance/corrections/${id}/approve`
                    : `/api/v1/attendance/leaves/${id}/review`;
                await attendanceRequest(endpoint, 'POST', { decision });
                toast(`${action === 'correction' ? 'Correction' : 'Leave request'} ${decision}.`);
                window.setTimeout(() => window.location.reload(), 500);
            } catch (error) {
                toast(error.message, 'error');
                button.disabled = false;
            }
        }));

        document.querySelectorAll('[data-attendance-toast]').forEach((button) => button.addEventListener('click', () => {
            handleAttendanceToast(button).catch((error) => toast(error.message, 'error'));
        }));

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
        search?.addEventListener('input', debounce(applyScreenFilters, 180));
        filters.forEach((filter) => filter.addEventListener('change', applyScreenFilters));

        document.querySelector('#daily-date')?.addEventListener('change', (event) => {
            const url = new URL(window.location.href);
            url.searchParams.set('date', event.target.value);
            window.location.assign(url.toString());
        });

        document.querySelectorAll('[data-copy-summary]').forEach((button) => button.addEventListener('click', async () => {
            const summary = `${document.querySelector('[data-total-count]')?.textContent || 0} students · ${['Present', 'Absent', 'Leave'].map((status) => `${document.querySelector(`[data-summary-count="${status}"]`)?.textContent || 0} ${status.toLowerCase()}`).join(' · ')}`;
            try { await navigator.clipboard.writeText(summary); } catch (error) { /* Clipboard access is optional. */ }
            toast('Attendance summary copied');
        }));

        const staffRows = [...document.querySelectorAll('[data-staff-row]')];
        const staffStatusMap = { Present: 'PRESENT', Late: 'LATE', Absent: 'ABSENT', Leave: 'ON_LEAVE' };
        const setStaffStatus = (row, status) => {
            row.dataset.status = status;
            row.querySelectorAll('[data-staff-status]').forEach((button) => {
                const active = button.dataset.staffStatus === status;
                button.classList.toggle('is-active', active);
                button.classList.toggle(`is-${button.dataset.staffStatus}`, active);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        };
        staffRows.forEach((row) => row.querySelectorAll('[data-staff-status]').forEach((button) => button.addEventListener('click', () => setStaffStatus(row, button.dataset.staffStatus))));
        document.querySelector('[data-mark-all-staff-present]')?.addEventListener('click', () => {
            staffRows.forEach((row) => setStaffStatus(row, 'Present'));
            toast('All staff members marked present');
        });
        document.querySelector('[data-save-staff-attendance]')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            if (!staffRows.length) { toast('No active staff members are available.'); return; }
            button.disabled = true;
            try {
                await attendanceRequest('/api/v1/attendance/employees/bulk', 'POST', {
                    date: document.querySelector('#staff-date')?.value,
                    records: staffRows.map((row) => ({
                        employee_id: Number(row.dataset.employeeId),
                        status: staffStatusMap[row.dataset.status] || 'NOT_MARKED',
                        arrival_time: row.querySelector('[data-staff-arrival]')?.value || null,
                        departure_time: row.querySelector('[data-staff-departure]')?.value || null,
                        remarks: row.querySelector('[data-staff-remark]')?.value || null,
                    })),
                });
                toast('Staff attendance saved.', 'success');
                window.setTimeout(() => window.location.reload(), 500);
            } catch (error) {
                toast(error.message, 'error');
            } finally {
                button.disabled = false;
            }
        });
        document.querySelector('#staff-date')?.addEventListener('change', (event) => {
            const url = new URL(window.location.href);
            url.searchParams.set('date', event.target.value);
            window.location.assign(url.toString());
        });

        const leaveModal = document.querySelector('[data-leave-modal]');
        const leaveForm = document.querySelector('[data-leave-form]');
        const closeLeaveModal = () => leaveModal?.setAttribute('hidden', 'hidden');
        document.querySelector('[data-open-leave-modal]')?.addEventListener('click', () => leaveModal?.removeAttribute('hidden'));
        document.querySelectorAll('[data-close-leave-modal]').forEach((button) => button.addEventListener('click', closeLeaveModal));
        leaveForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const applicant = form.elements.applicant.value.split(':');
            const submit = form.querySelector('[type="submit"]');
            if (applicant.length !== 2 || !applicant[1]) { toast('Choose an applicant.'); return; }
            if (form.elements.ends_on.value < form.elements.starts_on.value) { toast('The end date must be on or after the start date.'); return; }
            submit.disabled = true;
            try {
                await attendanceRequest('/api/v1/attendance/leaves', 'POST', {
                    [`${applicant[0]}_id`]: Number(applicant[1]),
                    starts_on: form.elements.starts_on.value,
                    ends_on: form.elements.ends_on.value,
                    leave_type: form.elements.leave_type.value,
                    reason: form.elements.reason.value,
                });
                toast('Leave request submitted for approval.', 'success');
                window.setTimeout(() => window.location.reload(), 500);
            } catch (error) {
                toast(error.message, 'error');
                submit.disabled = false;
            }
        });
    })();
