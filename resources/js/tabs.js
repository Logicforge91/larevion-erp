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
                        t.setAttribute('aria-selected', t === tab);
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
                        let newIndex = index;
                        
                        if (e.key === 'ArrowRight') newIndex = (index + 1) % tabs.length;
                        else if (e.key === 'ArrowLeft') newIndex = (index - 1 + tabs.length) % tabs.length;
                        else if (e.key === 'Home') newIndex = 0;
                        else if (e.key === 'End') newIndex = tabs.length - 1;
                        
                        if (newIndex !== index && !tabs[newIndex].disabled) {
                            e.preventDefault();
                            activateTab(tabs[newIndex]);
                            tabs[newIndex].focus();
                        }
                    });
                });
            });
        })();
