<script>
    (() => {
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'timetable-toast is-visible';
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2800);
        };
        const openModal = (name) => document.querySelector(`[data-timetable-modal="${name}"]`)?.removeAttribute('hidden');
        const closeModals = () => document.querySelectorAll('[data-timetable-modal]').forEach((modal) => modal.setAttribute('hidden', 'hidden'));
        document.querySelectorAll('[data-close-timetable-modal]').forEach((button) => button.addEventListener('click', closeModals));
        document.querySelector('[data-preview-timetable]')?.addEventListener('click', () => openModal('preview'));
        document.querySelectorAll('[data-open-substitution]').forEach((button) => button.addEventListener('click', () => openModal('substitution')));
        document.querySelector('[data-save-substitution]')?.addEventListener('click', () => { closeModals(); toast('Substitution saved and conflict updated'); });
        document.querySelectorAll('[data-print-timetable]').forEach((button) => button.addEventListener('click', () => window.print()));
        document.querySelector('[data-download-timetable]')?.addEventListener('click', () => { toast('PDF download prepared · use Save as PDF in the print dialog'); window.setTimeout(() => window.print(), 220); });
        document.querySelectorAll('[data-timetable-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.timetableToast)));
        document.querySelector('[data-scroll-conflicts]')?.addEventListener('click', () => document.querySelector('#timetable-conflicts')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        document.querySelector('[data-save-timetable]')?.addEventListener('click', () => { const saved = document.querySelector('[data-timetable-saved]'); if (saved) saved.textContent = 'Draft saved just now'; toast('Timetable draft saved'); });
        document.querySelector('[data-publish-timetable]')?.addEventListener('click', (event) => { document.querySelector('[data-timetable-status]').textContent = 'Published timetable'; event.currentTarget.innerHTML = '<svg class="icon icon-sm"><use href="#icon-check"/></svg> Published'; event.currentTarget.disabled = true; toast('Timetable published to the school portal'); });
        document.querySelector('[data-reset-timetable]')?.addEventListener('click', () => toast('Timetable reset to the last saved state'));
        document.querySelectorAll('[data-open-subject-legend]').forEach((button) => button.addEventListener('click', () => toast('Subject color legend expanded')));
        document.querySelectorAll('[data-timetable-room]').forEach((room) => room.addEventListener('click', () => { document.querySelectorAll('[data-timetable-room]').forEach((item) => item.classList.remove('is-selected')); room.classList.add('is-selected'); toast(`${room.dataset.timetableRoom} selected`); }));

        let draggedSlot = null;
        document.querySelectorAll('[data-timetable-slot][draggable="true"]').forEach((slot) => {
            slot.addEventListener('dragstart', () => { draggedSlot = slot; slot.classList.add('is-dragging'); });
            slot.addEventListener('dragend', () => { slot.classList.remove('is-dragging'); draggedSlot = null; });
        });
        document.querySelectorAll('[data-timetable-slot]').forEach((slot) => {
            slot.addEventListener('dragover', (event) => { if (draggedSlot && slot !== draggedSlot && !slot.classList.contains('is-break')) { event.preventDefault(); slot.classList.add('is-drop-target'); } });
            slot.addEventListener('dragleave', () => slot.classList.remove('is-drop-target'));
            slot.addEventListener('drop', (event) => {
                event.preventDefault();
                slot.classList.remove('is-drop-target');
                if (!draggedSlot || slot === draggedSlot || slot.classList.contains('is-break')) return;
                const sourceHtml = draggedSlot.innerHTML;
                const sourceClass = draggedSlot.className;
                draggedSlot.innerHTML = slot.innerHTML;
                draggedSlot.className = slot.className;
                slot.innerHTML = sourceHtml;
                slot.className = sourceClass;
                toast('Lesson moved · conflict check updated');
            });
        });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeModals(); });
    })();
</script>
