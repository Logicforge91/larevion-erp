(() => {
        const workspace = document.querySelector('[data-examination-workspace]');

        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

        const request = async (path, method = 'GET', payload = null) => {
            const apiToken = document.querySelector('meta[name="api-token"]')?.content;
            const response = await fetch(path, {
                method,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    ...(apiToken ? { Authorization: `Bearer ${apiToken}` } : {}),
                },
                body: payload ? JSON.stringify(payload) : undefined,
            });
            const result = await window.EdunexaUI.readApiResponse(response, 'The examination request failed.');
            return result.data;
        };

        const setBusy = (button, busy) => {
            if (!button) return;
            button.disabled = busy;
            button.dataset.originalLabel ??= button.textContent.trim();
            if (busy) button.textContent = 'Saving…';
            else button.textContent = button.dataset.originalLabel;
        };

        const slugify = (value) => value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');

        const examinationForm = document.querySelector('[data-examination-form]');
        examinationForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const submit = event.submitter || form.querySelector('[data-exam-submit-form]');
            const classOptions = [...form.querySelectorAll('[name="academic_class_ids[]"] option:checked')];
            const subjectOptions = [...form.querySelectorAll('[name="subject_ids[]"] option:checked')];
            if (!classOptions.length || !subjectOptions.length) {
                toast('Select at least one class and one subject.');
                return;
            }

            const name = form.elements.name.value.trim();
            const startsOn = form.elements.starts_on.value;
            const codeBase = slugify(name).slice(0, 38) || 'examination';
            const subjects = classOptions.flatMap((classOption) => subjectOptions.map((subjectOption, subjectIndex) => ({
                subject_id: Number(subjectOption.value),
                academic_class_id: Number(classOption.value),
                maximum_marks: Number(subjectOption.dataset.maximumMarks || 100),
                minimum_marks: 0,
                sort_order: subjectIndex,
            })));
            const payload = {
                name,
                code: `${codeBase}-${Date.now().toString().slice(-10)}`.slice(0, 50),
                academic_year_id: Number(form.elements.academic_year_id.value),
                starts_on: startsOn,
                ends_on: form.elements.ends_on.value,
                subjects,
            };
            setBusy(submit, true);
            try {
                await request('/api/v1/exams', 'POST', payload);
                toast('Examination saved.', 'success');
                window.setTimeout(() => { window.location.href = workspace.dataset.afterCreateUrl || '/examinations'; }, 350);
            } catch (error) {
                toast(error.message, 'error');
                setBusy(submit, false);
            }
        });

        document.querySelector('[data-exam-grading-form]')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const submit = event.submitter || form.querySelector('[type="submit"]');
            const error = form.querySelector('[data-grade-form-error]');
            const values = Object.fromEntries(new FormData(form));
            const minimum = Number(values.minimum_percentage);
            const maximum = Number(values.maximum_percentage);
            if (!values.grade || !Number.isFinite(minimum) || !Number.isFinite(maximum) || minimum > maximum) {
                if (error) {
                    error.textContent = 'Enter a grade and a valid minimum/maximum range.';
                    error.hidden = false;
                }
                return;
            }
            const existingGrades = [...document.querySelectorAll('[data-grade-row]')].map((row, index) => ({
                minimum_percentage: Number(row.dataset.minimum),
                maximum_percentage: Number(row.dataset.maximum),
                grade: row.dataset.grade,
                grade_point: Number.isFinite(Number(row.dataset.points)) ? Number(row.dataset.points) : null,
                result_status: row.dataset.resultStatus === 'fail' ? 'fail' : 'pass',
                sort_order: index,
            }));
            const grades = [...existingGrades, {
                minimum_percentage: minimum,
                maximum_percentage: maximum,
                grade: values.grade,
                grade_point: values.grade_point === '' ? null : Number(values.grade_point),
                result_status: values.result_status || 'pass',
                sort_order: existingGrades.length,
            }];
            setBusy(submit, true);
            if (error) error.hidden = true;
            try {
                await request('/api/v1/grading-systems', 'POST', {
                    name: `${workspace?.dataset.academicYear || 'School'} grading scale`,
                    code: `${slugify(workspace?.dataset.academicYear || 'school')}-grading-${Date.now().toString().slice(-8)}`.slice(0, 40),
                    pass_percentage: 40,
                    is_default: true,
                    grades,
                });
                toast('Grading scale saved.', 'success');
                window.setTimeout(() => window.location.reload(), 350);
            } catch (requestError) {
                if (error) {
                    error.textContent = requestError.message;
                    error.hidden = false;
                } else {
                    toast(requestError.message, 'error');
                }
                setBusy(submit, false);
            }
        });

        const gradeFor = (score) => {
            if (score >= 90) return 'A+';
            if (score >= 80) return 'A';
            if (score >= 70) return 'B';
            if (score >= 60) return 'C';
            if (score >= 50) return 'D';
            return 'F';
        };

        const markRows = [...document.querySelectorAll('[data-mark-row]')];
        const markInputs = [...document.querySelectorAll('[data-mark-input]')];
        const updateMarkRow = (row) => {
            const inputs = [...row.querySelectorAll('[data-mark-input]')];
            let total = 0;
            let complete = inputs.length > 0;
            inputs.forEach((input) => {
                const value = input.value.trim();
                const maximum = Number(input.dataset.markMaximum || input.max || 0);
                const error = input.closest('.mark-input-wrap')?.querySelector('[data-mark-error]');
                input.classList.remove('is-invalid');
                if (error) error.textContent = '';
                if (value === '') {
                    complete = false;
                    return;
                }
                const score = Number(value);
                if (!Number.isFinite(score) || score < 0 || score > maximum) {
                    input.classList.add('is-invalid');
                    if (error) error.textContent = `0–${maximum}`;
                    complete = false;
                    return;
                }
                total += score;
            });
            const totalNode = row.querySelector('[data-mark-total]');
            const gradeNode = row.querySelector('[data-mark-grade]');
            const maximum = inputs.reduce((sum, input) => sum + Number(input.dataset.markMaximum || input.max || 0), 0);
            if (totalNode) totalNode.textContent = complete ? String(Number(total.toFixed(2))) : '—';
            if (gradeNode) gradeNode.textContent = complete && maximum > 0 ? gradeFor((total / maximum) * 100) : '—';
            return { complete, invalid: inputs.some((input) => input.classList.contains('is-invalid')) };
        };

        const updateValidation = () => {
            const validation = document.querySelector('[data-marks-validation]');
            if (!validation || !markInputs.length) return;
            const missing = markInputs.filter((input) => input.value.trim() === '').length;
            const invalid = markInputs.filter((input) => input.classList.contains('is-invalid')).length;
            const title = validation.querySelector('[data-validation-title]');
            const message = validation.querySelector('[data-validation-message]');
            if (invalid) {
                if (title) title.textContent = `${invalid} mark${invalid === 1 ? '' : 's'} need correction`;
                if (message) message.textContent = 'Correct highlighted values before saving this register.';
            } else if (missing) {
                if (title) title.textContent = `${missing} mark${missing === 1 ? '' : 's'} still missing`;
                if (message) message.textContent = 'Save draft to keep missing values, or complete every mark before submitting.';
            } else {
                if (title) title.textContent = 'All marks are complete';
                if (message) message.textContent = 'The register is ready for verification.';
            }
        };

        markRows.forEach((row) => {
            row.querySelectorAll('[data-mark-input]').forEach((input) => input.addEventListener('input', () => {
                updateMarkRow(row);
                updateValidation();
            }));
            updateMarkRow(row);
        });
        updateValidation();

        document.querySelectorAll('[data-focus-invalid]').forEach((button) => button.addEventListener('click', () => {
            const invalid = markInputs.find((input) => input.classList.contains('is-invalid')) || markInputs.find((input) => input.value.trim() === '');
            invalid?.focus();
        }));

        const saveMarks = async (submitForVerification = false) => {
            const examId = workspace.dataset.markExamId;
            if (!examId || !markInputs.length) {
                throw new Error('There are no marks available to save.');
            }
            const states = markRows.map(updateMarkRow);
            updateValidation();
            if (states.some((state) => state.invalid)) {
                throw new Error('Correct the highlighted marks before saving.');
            }
            if (submitForVerification && states.some((state) => !state.complete)) {
                throw new Error('Complete every mark before submitting for verification.');
            }
            const marks = markInputs.map((input) => ({
                exam_subject_id: Number(input.dataset.examSubjectId),
                exam_assessment_id: Number(input.dataset.examAssessmentId),
                student_id: Number(input.dataset.studentId),
                marks: input.value.trim() === '' ? null : Number(input.value),
                status: input.value.trim() === '' ? 'missing' : 'entered',
            }));
            await request(`/api/v1/exams/${examId}/marks/bulk`, 'POST', { marks });
        };

        document.querySelectorAll('[data-save-marks]').forEach((button) => button.addEventListener('click', async () => {
            setBusy(button, true);
            try {
                await saveMarks();
                toast('Marks draft saved.', 'success');
                window.setTimeout(() => window.location.reload(), 350);
            } catch (error) {
                toast(error.message, 'error');
                setBusy(button, false);
            }
        }));
        document.querySelectorAll('[data-submit-marks]').forEach((button) => button.addEventListener('click', async () => {
            setBusy(button, true);
            try {
                await saveMarks(true);
                toast('Marks submitted for verification.', 'success');
                window.setTimeout(() => window.location.reload(), 350);
            } catch (error) {
                toast(error.message, 'error');
                setBusy(button, false);
            }
        }));

        const applyVerificationFilter = () => {
            const filter = document.querySelector('[data-verification-filter]')?.value || '';
            document.querySelectorAll('[data-verification-row]').forEach((row) => { row.hidden = Boolean(filter && row.dataset.status !== filter); });
        };
        document.querySelector('[data-verification-filter]')?.addEventListener('change', applyVerificationFilter);
        document.querySelector('[data-verification-select-all]')?.addEventListener('change', (event) => {
            document.querySelectorAll('[data-verification-checkbox]:not(:disabled)').forEach((checkbox) => { checkbox.checked = event.currentTarget.checked; });
        });

        const verifySelection = async (status, checkboxes) => {
            const groups = new Map();
            checkboxes.forEach((checkbox) => {
                const key = `${checkbox.dataset.examId}:${checkbox.dataset.examSubjectId}`;
                groups.set(key, { examId: checkbox.dataset.examId, examSubjectId: checkbox.dataset.examSubjectId });
            });
            if (!groups.size) throw new Error('Select at least one pending mark.');
            for (const group of groups.values()) {
                await request(`/api/v1/exams/${group.examId}/marks/verify`, 'POST', { exam_subject_id: Number(group.examSubjectId), status });
            }
        };

        document.querySelectorAll('[data-verify-selected]').forEach((button) => button.addEventListener('click', async () => {
            const checkboxes = [...document.querySelectorAll('[data-verification-checkbox]:checked')];
            setBusy(button, true);
            try {
                await verifySelection('verified', checkboxes);
                toast('Selected mark batches verified.', 'success');
                window.setTimeout(() => window.location.reload(), 350);
            } catch (error) {
                toast(error.message, 'error');
                setBusy(button, false);
            }
        }));
        document.querySelectorAll('[data-reject-selected]').forEach((button) => button.addEventListener('click', async () => {
            const checkboxes = [...document.querySelectorAll('[data-verification-checkbox]:checked')];
            setBusy(button, true);
            try {
                await verifySelection('rejected', checkboxes);
                toast('Selected mark batches rejected.', 'success');
                window.setTimeout(() => window.location.reload(), 350);
            } catch (error) {
                toast(error.message, 'error');
                setBusy(button, false);
            }
        }));
        document.querySelectorAll('[data-verify-mark]').forEach((button) => button.addEventListener('click', async () => {
            setBusy(button, true);
            try {
                await request(`/api/v1/exams/${button.dataset.examId}/marks/verify`, 'POST', { exam_subject_id: Number(button.dataset.examSubjectId), status: 'verified' });
                toast('Mark batch verified.', 'success');
                window.setTimeout(() => window.location.reload(), 350);
            } catch (error) {
                toast(error.message, 'error');
                setBusy(button, false);
            }
        }));

        document.querySelectorAll('[data-exam-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.examToast)));
        document.querySelectorAll('[data-exam-print]').forEach((button) => button.addEventListener('click', () => window.print()));
        document.querySelectorAll('[data-download-report-card]').forEach((button) => button.addEventListener('click', () => {
            const pdfUrl = button.dataset.reportCardPdf;
            if (pdfUrl) window.location.assign(pdfUrl);
        }));

        document.querySelectorAll('[data-publish-action]').forEach((button) => button.addEventListener('click', async () => {
            const examId = button.dataset.examId;
            const action = button.dataset.publishAction;
            if (!examId) return;
            const paths = {
                preview: `/api/v1/exams/${examId}/results/preview`,
                approval: `/api/v1/exams/${examId}/results/approve`,
                publish: `/api/v1/exams/${examId}/results/publish`,
            };
            setBusy(button, true);
            try {
                await request(paths[action], action === 'preview' ? 'GET' : 'POST');
                toast(action === 'preview' ? 'Result preview loaded.' : action === 'approval' ? 'Approval completed.' : 'Results published.');
                if (action !== 'preview') window.setTimeout(() => window.location.reload(), 350);
            } catch (error) {
                toast(error.message, 'error');
                setBusy(button, false);
            }
        }));
    })();
