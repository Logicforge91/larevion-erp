(() => {
            const tabsContainers = document.querySelectorAll('.ex-tabs:not([data-initialized])');
            tabsContainers.forEach(container => {
                container.setAttribute('data-initialized', 'true');
                
                const tabs = container.querySelectorAll('[role="tab"]');
                const panels = container.querySelectorAll('[role="tabpanel"]');
                const indicator = container.querySelector('.ex-tabs__indicator');
                
                const activateTab = (tab) => {
                    const key = tab.dataset.tab;
                    
                    tabs.forEach(t => {
                        t.classList.toggle('is-active', t === tab);
                        t.setAttribute('aria-selected', String(t === tab));
                        t.tabIndex = t === tab ? 0 : -1;
                    });
                    
                    panels.forEach(p => {
                        const isActive = p.id === key + '-panel';
                        p.classList.toggle('is-active', isActive);
                        p.hidden = !isActive;
                    });
                    
                    if (indicator && tab) {
                        const rect = tab.getBoundingClientRect();
                        const containerRect = container.getBoundingClientRect();
                        indicator.style.width = rect.width + 'px';
                        indicator.style.left = (rect.left - containerRect.left) + 'px';
                    }
                };
                
                // Initialize indicator position
                const positionIndicator = () => {
                    const current = container.querySelector('[role="tab"].is-active');
                    if (!current || !indicator) return;
                    const rect = current.getBoundingClientRect();
                    const containerRect = container.getBoundingClientRect();
                    indicator.style.width = rect.width + 'px';
                    indicator.style.left = (rect.left - containerRect.left) + 'px';
                };
                positionIndicator();
                window.addEventListener('resize', positionIndicator);
                
                tabs.forEach(tab => {
                    tab.addEventListener('click', () => {
                        if (!tab.disabled) {
                            activateTab(tab);
                        }
                    });
                    
                    tab.addEventListener('keydown', (e) => {
                        const index = Array.from(tabs).indexOf(tab);
                        const direction = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
                        let newIndex = index;

                        if (direction !== 0) {
                            for (let offset = 1; offset <= tabs.length; offset += 1) {
                                const candidate = (index + (direction * offset) + tabs.length) % tabs.length;
                                if (!tabs[candidate].disabled) {
                                    newIndex = candidate;
                                    break;
                                }
                            }
                        } else if (e.key === 'Home' || e.key === 'End') {
                            const candidates = [...tabs].filter((candidate) => !candidate.disabled);
                            newIndex = e.key === 'Home'
                                ? tabs.indexOf(candidates[0])
                                : tabs.indexOf(candidates.at(-1));
                        }

                        if (newIndex !== index && tabs[newIndex] && !tabs[newIndex].disabled) {
                            e.preventDefault();
                            activateTab(tabs[newIndex]);
                            tabs[newIndex].focus();
                        }
                    });
                });
            });
        })();
