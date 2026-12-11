document.querySelectorAll('form[data-confirm]').forEach((form) => {
    if (form.closest('.super-admin-module-page')) {
        return;
    }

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

const portalFinder = document.querySelector('[data-portal-finder]');

if (portalFinder) {
    const searchInput = portalFinder.querySelector('[data-portal-search]');
    const filterButtons = [...portalFinder.querySelectorAll('[data-portal-filter]')];
    const portalCards = [...document.querySelectorAll('[data-portal-card]')];
    const count = portalFinder.querySelector('[data-portal-count]');
    const emptyState = document.querySelector('[data-portal-empty]');
    let activeFilter = 'all';

    const updatePortalResults = () => {
        const query = searchInput?.value.trim().toLowerCase() || '';
        let visibleCount = 0;

        portalCards.forEach((card) => {
            const matchesFilter = activeFilter === 'all' || card.dataset.portalGroup === activeFilter;
            const matchesQuery = !query || (card.dataset.portalSearchText || '').includes(query);
            const isVisible = matchesFilter && matchesQuery;

            card.hidden = !isVisible;
            if (isVisible) {
                visibleCount += 1;
            }
        });

        ['learner', 'team'].forEach((group) => {
            const groupHasVisibleCards = portalCards.some((card) => card.dataset.portalGroup === group && !card.hidden);
            const groupGrid = document.querySelector(`[data-portal-group-grid="${group}"]`);
            const groupHeading = document.querySelector(`[data-portal-group-heading="${group}"]`);

            if (groupGrid) {
                groupGrid.hidden = !groupHasVisibleCards;
            }
            if (groupHeading) {
                groupHeading.hidden = !groupHasVisibleCards;
            }
        });

        if (count) {
            count.textContent = `${visibleCount} ${visibleCount === 1 ? 'portal' : 'portals'} available`;
        }
        if (emptyState) {
            emptyState.hidden = visibleCount > 0;
        }
    };

    searchInput?.addEventListener('input', updatePortalResults);
    filterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activeFilter = button.dataset.portalFilter || 'all';
            filterButtons.forEach((filterButton) => {
                const isActive = filterButton === button;
                filterButton.classList.toggle('is-active', isActive);
                filterButton.setAttribute('aria-pressed', String(isActive));
            });
            updatePortalResults();
        });
    });
}
