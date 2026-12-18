(() => {
                document.querySelectorAll('[data-modal-source]').forEach((source) => {
                    const target = document.querySelector(`[data-modal-target="${source.dataset.modalSource}"]`);
                    if (target) {
                        source.hidden = false;
                        target.append(source);
                    }
                });

                const openButtons = [...document.querySelectorAll('[data-modal-open]')];
                const modals = [...document.querySelectorAll('[data-super-admin-modal]')];
                let activeTrigger = null;

                if (!openButtons.length || !modals.length) {
                    return;
                }

                if (modals.some((modal) => modal.classList.contains('is-open'))) {
                    document.body.classList.add('modal-open');
                }

                const closeModal = (modal) => {
                    modal?.classList.remove('is-open');
                    modal?.setAttribute('aria-hidden', 'true');
                    document.body.classList.remove('modal-open');
                    activeTrigger?.focus();
                    activeTrigger = null;
                };

                const openModal = (modal, trigger) => {
                    if (!modal) {
                        return;
                    }

                    activeTrigger = trigger;
                    modal.classList.add('is-open');
                    modal.setAttribute('aria-hidden', 'false');
                    document.body.classList.add('modal-open');
                    modal.querySelector('select, input, textarea, button')?.focus();
                };


                document.querySelectorAll('details').forEach((details, index) => {
                    const summary = [...details.children].find((child) => child.tagName === 'SUMMARY');
                    const forms = [...details.children].filter((child) => child.tagName === 'FORM');

                    if (!summary || !forms.length) {
                        return;
                    }

                    const recordName = details.closest('tr')?.querySelector('strong')?.textContent.trim() || '';
                    const summaryText = summary.textContent.trim();
                    const modalTitle = summaryText === 'Settings' ? `Workspace settings${recordName ? ` — ${recordName}` : ''}` : `${summaryText}${recordName ? ` ${recordName}` : ''}`;
                    const titleId = `super-admin-edit-title-${index}`;
                    const modal = document.createElement('div');
                    const backdrop = document.createElement('div');
                    const dialog = document.createElement('div');
                    const header = document.createElement('div');
                    const heading = document.createElement('div');
                    const eyebrow = document.createElement('p');
                    const title = document.createElement('h2');
                    const closeButton = document.createElement('button');
                    const formContent = document.createElement('div');

                    modal.className = 'ui-modal';
                    modal.dataset.superAdminModal = '';
                    modal.setAttribute('aria-hidden', 'true');
                    backdrop.className = 'ui-modal__backdrop';
                    backdrop.dataset.modalClose = '';
                    dialog.className = 'ui-modal__dialog ui-modal__dialog--wide';
                    dialog.setAttribute('role', 'dialog');
                    dialog.setAttribute('aria-modal', 'true');
                    dialog.setAttribute('aria-labelledby', titleId);
                    header.className = 'ui-modal__header';
                    heading.append(eyebrow, title);
                    eyebrow.className = 'eyebrow';
                    eyebrow.textContent = 'Quick edit';
                    title.id = titleId;
                    title.textContent = modalTitle;
                    closeButton.className = 'ui-button ui-button--icon';
                    closeButton.type = 'button';
                    closeButton.setAttribute('aria-label', 'Close form');
                    closeButton.dataset.modalClose = '';
                    closeButton.innerHTML = '<svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg>';
                    header.append(heading, closeButton);
                    formContent.className = 'listing-create-form';
                    forms.forEach((form) => formContent.append(form));
                    dialog.append(header, formContent);
                    modal.append(backdrop, dialog);
                    document.body.append(modal);
                    details.open = false;
                    summary.addEventListener('click', (event) => {
                        event.preventDefault();
                        openModal(modal, summary);
                    });
                    modals.push(modal);
                });

                openButtons.forEach((button) => button.addEventListener('click', () => openModal(document.getElementById(button.dataset.modalOpen), button)));
                modals.forEach((modal) => modal.querySelectorAll('[data-modal-close]').forEach((button) => button.addEventListener('click', () => closeModal(modal))));
                const userRole = document.querySelector('[data-user-role]');
                const userSchool = document.querySelector('[data-user-school]');
                const userSchoolHelp = document.querySelector('[data-user-school-help]');
                const syncUserSchool = () => {
                    if (!userRole || !userSchool) {
                        return;
                    }

                    const isPlatformUser = userRole.value === 'super_admin';
                    userSchool.disabled = isPlatformUser;
                    userSchool.required = !isPlatformUser;
                    if (isPlatformUser) {
                        userSchool.value = '';
                    }
                    if (userSchoolHelp) {
                        userSchoolHelp.textContent = isPlatformUser ? 'This account is connected to the platform, not a school.' : 'Required for school roles.';
                    }
                };
                userRole?.addEventListener('change', syncUserSchool);
                syncUserSchool();
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        closeModal(document.querySelector('.ui-modal.is-open'));
                    }
                });
            })();
