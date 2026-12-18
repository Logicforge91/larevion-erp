/**
 * Public portal browsing and dashboard preview interactions.
 * These features are page-scoped and are intentionally inert when their
 * data hooks are not present.
 */
export function initPortalExperience() {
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
                if (isVisible) visibleCount += 1;
            });

            ['learner', 'team'].forEach((group) => {
                const groupHasVisibleCards = portalCards.some((card) => card.dataset.portalGroup === group && !card.hidden);
                document.querySelector(`[data-portal-group-grid="${group}"]`)?.toggleAttribute('hidden', !groupHasVisibleCards);
                document.querySelector(`[data-portal-group-heading="${group}"]`)?.toggleAttribute('hidden', !groupHasVisibleCards);
            });

            if (count) count.textContent = `${visibleCount} ${visibleCount === 1 ? 'portal' : 'portals'} available`;
            if (emptyState) emptyState.hidden = visibleCount > 0;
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
        updatePortalResults();
    }

    const previewCard = document.querySelector('[data-preview-card]');
    if (previewCard) {
        const previewTabs = [...previewCard.querySelectorAll('[data-preview-role]')];
        const previewHeadline = previewCard.querySelector('[data-preview-headline]');
        const previewGreeting = previewCard.querySelector('[data-preview-greeting]');
        const previewMetrics = [...previewCard.querySelectorAll('[data-preview-metric]')];
        const previewAgenda = previewCard.querySelector('[data-preview-agenda]');
        const agendaItems = previewAgenda
            ? [...previewAgenda.querySelectorAll(':scope > div:not(.edunexa-dashboard-card__section-label)')]
            : [];

        previewTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                previewTabs.forEach((candidate) => {
                    const isActive = candidate === tab;
                    candidate.classList.toggle('is-active', isActive);
                    candidate.setAttribute('aria-pressed', String(isActive));
                });

                if (tab.dataset.previewAccent) previewCard.style.setProperty('--preview-accent', tab.dataset.previewAccent);
                if (previewHeadline && tab.dataset.previewHeadline) previewHeadline.textContent = tab.dataset.previewHeadline;
                if (previewGreeting && tab.dataset.previewRoleLabel) previewGreeting.textContent = `Good morning · ${tab.dataset.previewRoleLabel} view`;

                const focusIndex = Number(tab.dataset.previewFocus || 0);
                previewMetrics.forEach((metric, index) => metric.classList.toggle('is-focus', index === focusIndex));

                if (agendaItems.length > 1) {
                    const priorities = (tab.dataset.previewPriority || '').split(',').map((keyword) => keyword.trim()).filter(Boolean);
                    const rank = (item) => {
                        const index = priorities.findIndex((keyword) => item.textContent.toLowerCase().includes(keyword));
                        return index === -1 ? priorities.length : index;
                    };
                    [...agendaItems].sort((a, b) => rank(a) - rank(b)).forEach((item) => previewAgenda.appendChild(item));
                }
            });
        });
    }

    document.querySelectorAll('[data-edunexa-enquiry]').forEach((form) => {
        const submit = form.querySelector('button[type="submit"]');
        if (!submit) return;
        const label = submit.textContent;
        form.addEventListener('submit', () => {
            submit.disabled = true;
            submit.textContent = 'Sending…';
            form.setAttribute('aria-busy', 'true');
        });
        window.addEventListener('pageshow', () => {
            submit.disabled = false;
            submit.textContent = label;
            form.removeAttribute('aria-busy');
        });
    });
}
