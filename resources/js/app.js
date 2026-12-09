document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm || 'Continue with this workspace change?')) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll('form[data-tenant-switch]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const token = form.querySelector('input[name="_token"]')?.value;
        const tenantId = form.querySelector('select[name="tenant_id"]')?.value;
        const button = form.querySelector('button[type="submit"]');
        if (!token || !tenantId || !button) {
            return;
        }

        button.disabled = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ tenant_id: Number(tenantId) }),
            });
            if (!response.ok) {
                throw new Error('Workspace switch was denied. Check your active membership.');
            }
            window.location.reload();
        } catch (error) {
            window.alert(error.message);
            button.disabled = false;
        }
    });
});
