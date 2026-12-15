(() => {
            const wrappers = document.querySelectorAll('[data-dropdown]:not([data-initialized])');
            wrappers.forEach(wrapper => {
                wrapper.setAttribute('data-initialized', 'true');
                
                const trigger = wrapper.querySelector('[data-dropdown-trigger]');
                const panel = wrapper.querySelector('[data-dropdown-panel]');
                
                if (!trigger || !panel) return;
                
                let isOpen = false;
                
                const open = () => {
                    isOpen = true;
                    panel.hidden = false;
                    trigger.setAttribute('aria-expanded', 'true');
                    positionPanel();
                };
                
                const close = () => {
                    isOpen = false;
                    panel.hidden = true;
                    trigger.setAttribute('aria-expanded', 'false');
                };
                
                const toggle = () => isOpen ? close() : open();
                
                const positionPanel = () => {
                    const rect = trigger.getBoundingClientRect();
                    const panelRect = panel.getBoundingClientRect();
                    const viewportWidth = window.innerWidth;
                    const viewportHeight = window.innerHeight;
                    
                    let top = rect.bottom + 8;
                    let left = rect.right - panelRect.width;
                    
                    if (left < 8) left = 8;
                    if (left + panelRect.width > viewportWidth - 8) {
                        left = viewportWidth - panelRect.width - 8;
                    }
                    if (top + panelRect.height > viewportHeight - 8) {
                        top = rect.top - panelRect.height - 8;
                    }
                    
                    panel.style.top = top + 'px';
                    panel.style.left = left + 'px';
                };
                
                trigger.addEventListener('click', (e) => {
                    e.stopPropagation();
                    toggle();
                });
                
                document.addEventListener('click', (e) => {
                    if (!wrapper.contains(e.target)) {
                        close();
                    }
                });
                
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        close();
                    }
                });
                
                window.addEventListener('resize', () => {
                    if (isOpen) positionPanel();
                });
            });
        })();
