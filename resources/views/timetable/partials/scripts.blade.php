<script>
    (() => {
        const root = document.querySelector('.timetable-content');
        if (!root) return;

        const toast = (message) => {
            const region = document.querySelector('[data-timetable-toast-region]');
            if (!region) return;
            region.textContent = message;
            region.classList.add('is-visible');
            window.setTimeout(() => region.classList.remove('is-visible'), 3500);
        };

        const request = async (path, payload) => {
            const apiToken = document.querySelector('meta[name="api-token"]')?.content;
            const response = await fetch(path, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    ...(apiToken ? { 'Authorization': `Bearer ${apiToken}` } : {}),
                },
                body: JSON.stringify(payload ?? {}),
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                const errors = Object.values(result.errors ?? {}).flat().join(' ');
                throw new Error(errors || result.message || 'The timetable request failed.');
            }
            return result.data;
        };

        document.querySelectorAll('[data-print-timetable]').forEach((button) => button.addEventListener('click', () => window.print()));
        document.querySelector('[data-generate-timetable]')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            button.disabled = true;
            try {
                const data = {
                    academic_year_id: Number(root.dataset.academicYearId),
                    class_ids: [Number(root.dataset.classId)],
                    branch_id: root.dataset.branchId ? Number(root.dataset.branchId) : null,
                    name: `${document.querySelector('#timetable-class option:checked')?.textContent.trim() ?? 'Class'} timetable`,
                };
                await request('/api/v1/timetables/generate', data);
                window.location.reload();
            } catch (error) {
                toast(error.message);
                button.disabled = false;
            }
        });

        document.querySelector('[data-publish-timetable]')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            const timetableId = root.dataset.timetableId;
            if (!timetableId) return;
            button.disabled = true;
            try {
                await request(`/api/v1/timetables/${timetableId}/publish`);
                toast('Timetable validated and published.');
                window.location.reload();
            } catch (error) {
                toast(error.message);
                button.disabled = false;
            }
        });

        document.querySelector('[data-open-substitution]')?.addEventListener('click', () => document.querySelector('[data-timetable-modal="substitution"]')?.removeAttribute('hidden'));
        document.querySelectorAll('[data-close-timetable-modal]').forEach((button) => button.addEventListener('click', () => button.closest('[data-timetable-modal]')?.setAttribute('hidden', 'hidden')));
        const substitutionForm = document.querySelector('[data-substitution-form]');
        const updateSubstitutionDate = () => {
            const day = Number(substitutionForm?.elements.timetable_entry_id.selectedOptions[0]?.dataset.day);
            const dateInput = substitutionForm?.elements.substitution_date;
            if (!day || !dateInput) return;
            const date = new Date();
            const daysUntil = (day - (date.getDay() || 7) + 7) % 7;
            date.setDate(date.getDate() + daysUntil);
            dateInput.value = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
        };
        substitutionForm?.elements.timetable_entry_id.addEventListener('change', updateSubstitutionDate);
        updateSubstitutionDate();

        substitutionForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const payload = Object.fromEntries(new FormData(form));
            payload.timetable_entry_id = Number(payload.timetable_entry_id);
            payload.substitute_teacher_id = Number(payload.substitute_teacher_id);
            try {
                await request('/api/v1/teacher-substitutions', payload);
                toast('Substitute assigned successfully.');
                window.location.reload();
            } catch (error) {
                toast(error.message);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') document.querySelectorAll('[data-timetable-modal]').forEach((modal) => modal.setAttribute('hidden', 'hidden'));
        });
    })();
</script>
