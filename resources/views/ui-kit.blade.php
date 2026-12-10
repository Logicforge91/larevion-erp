@php
    $tableRows = [
        ['name' => 'Northbridge Academy', 'role' => 'School Admin', 'status' => 'active', 'updated' => 'Today, 09:42'],
        ['name' => 'Maya Patel', 'role' => 'Teacher', 'status' => 'pending', 'updated' => 'Yesterday'],
        ['name' => 'Riverside College', 'role' => 'Principal', 'status' => 'approved', 'updated' => '18 Oct 2026'],
        ['name' => 'Owen Williams', 'role' => 'Vendor', 'status' => 'inactive', 'updated' => '16 Oct 2026'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0F172A">
        <title>{{ config('app.name', 'Larevion') }} — UI kit</title>

        <script>
            (() => {
                try {
                    const savedTheme = localStorage.getItem('larevion-theme');
                    const preferredTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                    document.documentElement.dataset.theme = savedTheme || preferredTheme;
                } catch (error) {
                    document.documentElement.dataset.theme = 'light';
                }
            })();
        </script>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/css/erp-identity.css', 'resources/js/app.js'])
        @else
            <style>{!! file_get_contents(resource_path('css/app.css')) !!}{!! file_get_contents(resource_path('css/erp-identity.css')) !!}</style>
        @endif
    </head>
    <body class="ui-kit-page">
        <a class="skip-link" href="#ui-kit-main">Skip to component library</a>
        <svg class="icon-sprite" aria-hidden="true">
            <symbol id="icon-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></symbol>
            <symbol id="icon-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
            <symbol id="icon-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
            <symbol id="icon-close" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
            <symbol id="icon-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
            <symbol id="icon-search" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></symbol>
            <symbol id="icon-bell" viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></symbol>
            <symbol id="icon-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></symbol>
            <symbol id="icon-upload" viewBox="0 0 24 24"><path d="M12 16V4M7 9l5-5 5 5M5 20h14"/></symbol>
            <symbol id="icon-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></symbol>
            <symbol id="icon-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
            <symbol id="icon-moon" viewBox="0 0 24 24"><path d="M20 15.3A8.5 8.5 0 0 1 8.7 4 8.5 8.5 0 1 0 20 15.3Z"/></symbol>
            <symbol id="icon-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.65 17.65l1.42 1.42M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.65 6.35l1.42-1.42"/></symbol>
        </svg>

        <div class="ui-kit-shell">
            <header class="ui-kit-header">
                <a class="ui-kit-brand" href="{{ route('dashboard') }}" aria-label="Back to {{ config('app.name', 'Larevion') }} dashboard">
                    <span class="ui-kit-brand__mark"><svg class="ui-icon"><use href="#icon-grid"/></svg></span>
                    <span>{{ config('app.name', 'Larevion') }} <em>School OS</em></span>
                </a>
                <div class="ui-kit-header__actions">
                    <x-ui.badge status="information">Design system</x-ui.badge>
                    <button class="ui-icon-button" id="uiThemeToggle" type="button" aria-label="Toggle color mode">
                        <svg class="ui-icon ui-theme-icon--sun"><use href="#icon-sun"/></svg>
                        <svg class="ui-icon ui-theme-icon--moon"><use href="#icon-moon"/></svg>
                    </button>
                    <a class="ui-button ui-button--outline" href="{{ route('dashboard') }}">Back to dashboard</a>
                </div>
            </header>

            <main class="ui-kit-content" id="ui-kit-main">
                <div class="ui-kit-intro">
                    <div>
                        <p class="ui-eyebrow">Common UI components</p>
                        <h1>A calm, consistent kit for every portal.</h1>
                        <p>Reusable controls for school administration, teaching, learning, finance, HR, vendors and marketplace workflows.</p>
                    </div>
                    <div class="ui-kit-intro__meta"><strong>v1.0</strong><span>Accessible by default</span></div>
                </div>

                <section class="ui-kit-section" id="buttons" aria-labelledby="buttons-title">
                    <div class="ui-kit-section__heading"><div><p class="ui-eyebrow">Actions</p><h2 id="buttons-title">Buttons</h2></div><span>Primary, secondary, outline, danger, icon and loading</span></div>
                    <div class="ui-showcase ui-showcase--row">
                        <x-ui.button variant="primary" icon="plus">Primary</x-ui.button>
                        <x-ui.button variant="secondary">Secondary</x-ui.button>
                        <x-ui.button variant="outline">Outline</x-ui.button>
                        <x-ui.button variant="danger">Danger</x-ui.button>
                        <x-ui.button variant="icon" icon="bell" aria-label="Notifications" title="Notifications"></x-ui.button>
                        <x-ui.button variant="primary" loading>Loading</x-ui.button>
                    </div>
                </section>

                <section class="ui-kit-section" id="fields" aria-labelledby="fields-title">
                    <div class="ui-kit-section__heading"><div><p class="ui-eyebrow">Data entry</p><h2 id="fields-title">Inputs, selects and dates</h2></div><span>Clear labels, help text and validation space</span></div>
                    <div class="ui-kit-card">
                        <div class="ui-form-grid ui-form-grid--five">
                            <x-ui.input label="Text" name="demo_text" placeholder="School name" help="Use a clear, human label." />
                            <x-ui.input label="Number" name="demo_number" type="number" value="18" />
                            <x-ui.input label="Email" name="demo_email" type="email" placeholder="admin@school.edu" />
                            <x-ui.input label="Password" name="demo_password" type="password" value="password" />
                            <x-ui.input label="Search" name="demo_search" type="search" placeholder="Search records" />
                        </div>
                        <div class="ui-form-grid ui-form-grid--three ui-form-grid--spaced">
                            <label class="ui-field"><span class="ui-field__label">Single select</span><select class="ui-field__input"><option>All campuses</option><option>Northbridge Academy</option><option>Riverside College</option></select></label>
                            <div class="ui-field ui-multi-select" data-multi-select>
                                <span class="ui-field__label">Multi-select</span>
                                <button class="ui-field__input ui-select-trigger" type="button" aria-expanded="false">Choose roles <span>⌄</span></button>
                                <div class="ui-select-menu" role="listbox">
                                    <label><input type="checkbox" value="admin"> School Admin</label>
                                    <label><input type="checkbox" value="teacher"> Teacher</label>
                                    <label><input type="checkbox" value="parent"> Parent</label>
                                </div>
                            </div>
                            <div class="ui-field ui-search-select" data-search-select>
                                <label class="ui-field__label" for="searchableRole">Searchable select</label>
                                <input class="ui-field__input" id="searchableRole" type="search" placeholder="Search a role..." data-search-input>
                                <div class="ui-search-options" role="listbox"><button type="button">Principal</button><button type="button">Accountant</button><button type="button">Vendor manager</button></div>
                            </div>
                        </div>
                        <div class="ui-form-grid ui-form-grid--three ui-form-grid--spaced">
                            <x-ui.input label="Single date" name="demo_date" type="date" />
                            <div class="ui-field ui-date-range"><span class="ui-field__label">Date range</span><div><input class="ui-field__input" type="date" aria-label="Start date"><span>to</span><input class="ui-field__input" type="date" aria-label="End date"></div></div>
                            <div class="ui-field"><span class="ui-field__label">Validation example</span><input class="ui-field__input is-invalid" value="Not a valid email"><span class="ui-field__message ui-field__message--error">Enter a valid school email.</span></div>
                        </div>
                    </div>
                </section>

                <section class="ui-kit-section" id="cards" aria-labelledby="cards-title">
                    <div class="ui-kit-section__heading"><div><p class="ui-eyebrow">Content</p><h2 id="cards-title">Cards and status badges</h2></div><span>Summary, statistics, profile and information</span></div>
                    <div class="ui-card-grid">
                        <x-ui.card title="Active schools" subtitle="Network summary" variant="stat"><strong class="ui-stat-value">18</strong><span class="ui-stat-trend">+2 this term</span></x-ui.card>
                        <x-ui.card title="Portal health" subtitle="Statistics"><div class="ui-progress"><span style="width: 94%"></span></div><strong class="ui-card-metric">94%</strong><span class="ui-muted">All services operational</span></x-ui.card>
                        <x-ui.card title="Alex Silva" subtitle="Profile" variant="profile"><div class="ui-profile"><div class="ui-avatar">AS</div><div><strong>Super administrator</strong><span>alex@larevion.edu</span></div></div></x-ui.card>
                        <x-ui.card title="Information" subtitle="School branding is admin-only"><p class="ui-muted">Changes are checked for contrast before they reach a login screen.</p><x-ui.badge status="approved">Approved</x-ui.badge></x-ui.card>
                    </div>
                    <div class="ui-showcase ui-showcase--row ui-showcase--wrap"><x-ui.badge status="active">Active</x-ui.badge><x-ui.badge status="inactive">Inactive</x-ui.badge><x-ui.badge status="pending">Pending</x-ui.badge><x-ui.badge status="approved">Approved</x-ui.badge><x-ui.badge status="information">Information</x-ui.badge></div>
                </section>

                <section class="ui-kit-section" id="table" aria-labelledby="table-title">
                    <div class="ui-kit-section__heading"><div><p class="ui-eyebrow">Operations</p><h2 id="table-title">Table with filters, sorting and bulk actions</h2></div><span>Responsive table pattern</span></div>
                    <div class="ui-card ui-table-card">
                        <div class="ui-table-toolbar"><label class="ui-table-search"><svg class="ui-icon"><use href="#icon-search"/></svg><input type="search" placeholder="Filter users and schools" data-table-filter></label><div class="ui-table-toolbar__actions"><span class="ui-selection-count" data-selection-count>0 selected</span><x-ui.button variant="outline" icon="upload">Export</x-ui.button><x-ui.button variant="primary" icon="plus">Add record</x-ui.button></div></div>
                        <div class="ui-table-wrap"><table class="data-table ui-table" data-ui-table><thead><tr><th><input type="checkbox" data-select-all aria-label="Select all rows"></th><th><button class="ui-sort-button" type="button" data-sort="name">Name ↕</button></th><th><button class="ui-sort-button" type="button" data-sort="role">Role ↕</button></th><th><button class="ui-sort-button" type="button" data-sort="status">Status ↕</button></th><th><button class="ui-sort-button" type="button" data-sort="updated">Updated ↕</button></th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>
                            @foreach($tableRows as $row)
                                <tr data-row data-name="{{ strtolower($row['name']) }}" data-role="{{ strtolower($row['role']) }}" data-status="{{ $row['status'] }}" data-updated="{{ $row['updated'] }}"><td><input type="checkbox" data-row-select aria-label="Select {{ $row['name'] }}"></td><td><strong>{{ $row['name'] }}</strong></td><td>{{ $row['role'] }}</td><td><x-ui.badge :status="$row['status']">{{ ucfirst($row['status']) }}</x-ui.badge></td><td>{{ $row['updated'] }}</td><td><button class="ui-more-button" type="button" aria-label="More actions">•••</button></td></tr>
                            @endforeach
                        </tbody></table></div>
                        <div class="ui-pagination"><span>Showing 1–4 of 18 records</span><div><button class="ui-page-button" type="button" disabled>‹</button><button class="ui-page-button is-current" type="button">1</button><button class="ui-page-button" type="button">2</button><button class="ui-page-button" type="button">3</button><button class="ui-page-button" type="button">›</button></div></div>
                    </div>
                </section>

                <section class="ui-kit-section" id="overlays" aria-labelledby="overlays-title">
                    <div class="ui-kit-section__heading"><div><p class="ui-eyebrow">Focused work</p><h2 id="overlays-title">Modal, drawer, tabs and stepper</h2></div><span>Confirmation, quick create and record navigation</span></div>
                    <div class="ui-showcase ui-showcase--row ui-showcase--wrap"><x-ui.button variant="outline" data-modal-open="demoModal">Open confirmation modal</x-ui.button><x-ui.button variant="secondary" data-drawer-open="demoDrawer">Open detail drawer</x-ui.button></div>
                    <div class="ui-card ui-tabs-card" data-ui-tabs>
                        <div class="ui-tabs" role="tablist"><button class="ui-tab is-active" type="button" role="tab" aria-selected="true" data-tab="overviewTab">Overview</button><button class="ui-tab" type="button" role="tab" aria-selected="false" data-tab="activityTab">Activity</button><button class="ui-tab" type="button" role="tab" aria-selected="false" data-tab="settingsTab">Settings</button></div>
                        <div class="ui-tab-panel is-active" id="overviewTab" role="tabpanel"><strong>Module-level navigation</strong><p class="ui-muted">Use tabs to keep related school, user or record views together.</p></div><div class="ui-tab-panel" id="activityTab" role="tabpanel"><strong>Record activity</strong><p class="ui-muted">Recent updates, approvals and audit events can live here.</p></div><div class="ui-tab-panel" id="settingsTab" role="tabpanel"><strong>Record settings</strong><p class="ui-muted">Keep configuration close without leaving the current context.</p></div>
                    </div>
                    <div class="ui-card ui-stepper-card"><div class="ui-stepper" data-stepper><div class="ui-step is-active"><span>1</span><strong>Basics</strong></div><i></i><div class="ui-step"><span>2</span><strong>People</strong></div><i></i><div class="ui-step"><span>3</span><strong>Review</strong></div><div class="ui-stepper__body"><p data-step-copy>Start with the school or vendor basics.</p><div class="ui-stepper__actions"><button class="ui-button ui-button--outline" type="button" data-step-back disabled>Back</button><button class="ui-button ui-button--primary" type="button" data-step-next>Next step</button></div></div></div></div>
                </section>

                <section class="ui-kit-section" id="feedback" aria-labelledby="feedback-title">
                    <div class="ui-kit-section__heading"><div><p class="ui-eyebrow">Feedback</p><h2 id="feedback-title">Toast, uploader, editor and loading states</h2></div><span>Success, error, warning, information and validation</span></div>
                    <div class="ui-feedback-grid">
                        <div class="ui-card"><div class="ui-card__header"><div><h3>Toast messages</h3><p>Short-lived contextual feedback</p></div></div><div class="ui-showcase ui-showcase--wrap"><button class="ui-button ui-button--success" type="button" data-toast="success">Success</button><button class="ui-button ui-button--danger" type="button" data-toast="error">Error</button><button class="ui-button ui-button--warning" type="button" data-toast="warning">Warning</button><button class="ui-button ui-button--secondary" type="button" data-toast="information">Information</button></div></div>
                        <div class="ui-card"><div class="ui-card__header"><div><h3>File uploader</h3><p>Drag-and-drop, preview and validation</p></div></div><label class="ui-dropzone" data-dropzone><input type="file" accept="image/png,image/jpeg,application/pdf" data-file-input><svg class="ui-icon"><use href="#icon-upload"/></svg><strong>Drop files here or browse</strong><span>PNG, JPG or PDF · 5 MB max</span><div class="ui-file-list" data-file-list></div></label></div>
                        <div class="ui-card"><div class="ui-card__header"><div><h3>Rich text editor</h3><p>Notices, homework and content</p></div></div><div class="ui-editor"><div class="ui-editor__toolbar"><button type="button" data-command="bold"><strong>B</strong></button><button type="button" data-command="italic"><em>I</em></button><button type="button" data-command="insertUnorderedList">☷</button></div><div class="ui-editor__body" contenteditable="true" role="textbox" aria-label="Rich text editor">Write a notice for families, teachers or students...</div></div></div>
                        <div class="ui-card"><div class="ui-card__header"><div><h3>Skeleton loader</h3><p>Loading state for cards and lists</p></div><button class="ui-icon-button" type="button" data-skeleton-toggle aria-label="Toggle skeleton">↻</button></div><div class="ui-skeleton-demo" data-skeleton-target><div class="ui-skeleton ui-skeleton--avatar"></div><div><div class="ui-skeleton ui-skeleton--line"></div><div class="ui-skeleton ui-skeleton--line ui-skeleton--short"></div></div></div></div>
                    </div>
                </section>

                <section class="ui-kit-section" id="calendar-chart" aria-labelledby="calendar-title">
                    <div class="ui-kit-section__heading"><div><p class="ui-eyebrow">Planning and insight</p><h2 id="calendar-title">Calendar, charts and empty states</h2></div><span>Day, week, month, bar, line, pie and donut</span></div>
                    <div class="ui-planning-grid">
                        <div class="ui-card ui-calendar-card"><div class="ui-card__header"><div><h3>Academic calendar</h3><p>Switch between day, week and month views</p></div><div class="ui-calendar-switch"><button class="is-active" type="button" data-calendar-view="month">Month</button><button type="button" data-calendar-view="week">Week</button><button type="button" data-calendar-view="day">Day</button></div></div><div class="ui-calendar" data-calendar><div class="ui-calendar__title"><button type="button">‹</button><strong data-calendar-label>October 2026</strong><button type="button">›</button></div><div class="ui-calendar__grid ui-calendar__grid--month" data-calendar-grid><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>@for($day = 1; $day <= 31; $day++)<button type="button" class="{{ $day === 20 ? 'is-today' : '' }}">{{ $day }}</button>@endfor</div></div></div>
                        <div class="ui-card ui-chart-card"><div class="ui-card__header"><div><h3>Attendance insights</h3><p>Bar, line, pie and donut patterns</p></div><x-ui.badge status="information">Component example</x-ui.badge></div><div class="ui-chart-tabs"><button class="is-active" type="button" data-chart-view="bar">Bar</button><button type="button" data-chart-view="line">Line</button><button type="button" data-chart-view="pie">Pie</button><button type="button" data-chart-view="donut">Donut</button></div><div class="ui-chart ui-chart--bar" data-chart><div class="ui-chart__bars"><i style="height: 54%"><span>Mon</span></i><i style="height: 72%"><span>Tue</span></i><i style="height: 64%"><span>Wed</span></i><i style="height: 86%"><span>Thu</span></i><i style="height: 78%"><span>Fri</span></i></div><svg class="ui-chart__line" viewBox="0 0 400 150" preserveAspectRatio="none"><polyline points="0,112 80,75 160,92 240,48 320,62 400,30"/></svg><div class="ui-pie"><span>78%<small>example</small></span></div><div class="ui-donut"><span>78%<small>example</small></span></div></div></div>
                    </div>
                    <div class="ui-card ui-empty-card"><div class="ui-empty-state"><div class="ui-empty-state__icon"><svg class="ui-icon"><use href="#icon-calendar"/></svg></div><h3>No timetable published</h3><p>Publish a timetable to help teachers, students and families plan the week.</p><x-ui.button variant="primary" icon="plus">Create timetable</x-ui.button></div></div>
                </section>

                <section class="ui-kit-section" id="navigation" aria-labelledby="navigation-title">
                    <div class="ui-kit-section__heading"><div><p class="ui-eyebrow">Navigation</p><h2 id="navigation-title">Breadcrumbs and timelines</h2></div><span>Hierarchical navigation, activity, orders and approval history</span></div>
                    <div class="ui-card ui-navigation-card"><nav class="ui-breadcrumbs" aria-label="Breadcrumb"><a href="{{ route('super-admin.schools') }}">Schools</a><span>/</span><a href="{{ route('school-admin.dashboard') }}">Northbridge Academy</a><span>/</span><strong>Staff</strong></nav><div class="ui-timeline"><div class="ui-timeline__item is-complete"><span class="ui-timeline__marker">✓</span><div><strong>Staff import approved</strong><p>Alex Silva approved 24 teacher records.</p><time>Today, 09:42</time></div></div><div class="ui-timeline__item is-active"><span class="ui-timeline__marker">2</span><div><strong>Accounts are being provisioned</strong><p>Invitations will be sent when the review is complete.</p><time>In progress</time></div></div><div class="ui-timeline__item"><span class="ui-timeline__marker">3</span><div><strong>Onboarding complete</strong><p>Teachers can access their portal and mobile app.</p><time>Next</time></div></div></div></div>
                </section>
            </main>
        </div>

        <div class="ui-modal" id="demoModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="demoModalTitle"><div class="ui-modal__backdrop" data-modal-close></div><div class="ui-modal__dialog"><div class="ui-modal__header"><div><p class="ui-eyebrow">Confirmation</p><h2 id="demoModalTitle">Archive this record?</h2></div><button class="ui-icon-button" type="button" data-modal-close aria-label="Close modal">×</button></div><p class="ui-muted">The record will leave active views but can be restored by an administrator.</p><div class="ui-modal__actions"><button class="ui-button ui-button--outline" type="button" data-modal-close>Cancel</button><button class="ui-button ui-button--danger" type="button" data-modal-close data-toast="success">Archive record</button></div></div></div>
        <aside class="ui-drawer" id="demoDrawer" aria-hidden="true" aria-labelledby="demoDrawerTitle"><div class="ui-drawer__backdrop" data-drawer-close></div><div class="ui-drawer__panel"><div class="ui-modal__header"><div><p class="ui-eyebrow">Quick edit</p><h2 id="demoDrawerTitle">Northbridge Academy</h2></div><button class="ui-icon-button" type="button" data-drawer-close aria-label="Close drawer">×</button></div><div class="ui-drawer__body"><x-ui.input label="School name" name="drawer_school" value="Northbridge Academy" /><x-ui.input label="Primary contact" name="drawer_contact" value="principal@northbridge.edu" type="email" /><label class="ui-field"><span class="ui-field__label">Status</span><select class="ui-field__input"><option>Active</option><option>Pending</option></select></label></div><div class="ui-drawer__footer"><button class="ui-button ui-button--outline" type="button" data-drawer-close>Cancel</button><button class="ui-button ui-button--primary" type="button" data-drawer-close data-toast="success">Save changes</button></div></div></aside>
        <div class="ui-toast-stack" data-toast-stack aria-live="polite" aria-atomic="true"></div>

        <script>
            (() => {
                const root = document.documentElement;
                const themeToggle = document.getElementById('uiThemeToggle');
                const setTheme = (theme) => {
                    root.dataset.theme = theme;
                    try { localStorage.setItem('larevion-theme', theme); } catch (error) { /* storage optional */ }
                };
                themeToggle?.addEventListener('click', () => setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark'));

                const closeOnEscape = (event) => {
                    if (event.key !== 'Escape') return;
                    document.querySelectorAll('.ui-modal.is-open, .ui-drawer.is-open').forEach((element) => element.classList.remove('is-open'));
                };
                document.addEventListener('keydown', closeOnEscape);
                document.querySelectorAll('[data-modal-open]').forEach((button) => button.addEventListener('click', () => document.getElementById(button.dataset.modalOpen)?.classList.add('is-open')));
                document.querySelectorAll('[data-modal-close]').forEach((button) => button.addEventListener('click', () => button.closest('.ui-modal')?.classList.remove('is-open')));
                document.querySelectorAll('[data-drawer-open]').forEach((button) => button.addEventListener('click', () => document.getElementById(button.dataset.drawerOpen)?.classList.add('is-open')));
                document.querySelectorAll('[data-drawer-close]').forEach((button) => button.addEventListener('click', () => button.closest('.ui-drawer')?.classList.remove('is-open')));

                document.querySelectorAll('[data-multi-select]').forEach((select) => {
                    const trigger = select.querySelector('.ui-select-trigger');
                    trigger?.addEventListener('click', () => {
                        const isOpen = select.classList.toggle('is-open');
                        trigger.setAttribute('aria-expanded', String(isOpen));
                    });
                    select.querySelectorAll('input').forEach((input) => input.addEventListener('change', () => {
                        const count = select.querySelectorAll('input:checked').length;
                        trigger.firstChild.textContent = count ? `${count} selected ` : 'Choose roles ';
                    }));
                });
                document.querySelectorAll('[data-search-select]').forEach((select) => {
                    const input = select.querySelector('[data-search-input]');
                    const options = [...select.querySelectorAll('.ui-search-options button')];
                    input?.addEventListener('focus', () => select.classList.add('is-open'));
                    input?.addEventListener('input', () => options.forEach((option) => option.hidden = !option.textContent.toLowerCase().includes(input.value.toLowerCase())));
                    options.forEach((option) => option.addEventListener('click', () => { input.value = option.textContent; select.classList.remove('is-open'); }));
                });

                document.querySelectorAll('[data-ui-tabs]').forEach((tabs) => tabs.querySelectorAll('[data-tab]').forEach((button) => button.addEventListener('click', () => {
                    tabs.querySelectorAll('[data-tab]').forEach((tab) => { tab.classList.remove('is-active'); tab.setAttribute('aria-selected', 'false'); });
                    tabs.querySelectorAll('.ui-tab-panel').forEach((panel) => panel.classList.remove('is-active'));
                    button.classList.add('is-active'); button.setAttribute('aria-selected', 'true'); tabs.querySelector(`#${button.dataset.tab}`)?.classList.add('is-active');
                })));

                document.querySelectorAll('[data-stepper]').forEach((stepper) => {
                    let current = 0;
                    const steps = [...stepper.querySelectorAll('.ui-step')];
                    const copy = stepper.querySelector('[data-step-copy]');
                    const descriptions = ['Start with the school or vendor basics.', 'Add people, roles and permissions.', 'Review details before creating the workflow.'];
                    const render = () => { steps.forEach((step, index) => step.classList.toggle('is-active', index <= current)); copy.textContent = descriptions[current]; stepper.querySelector('[data-step-back]').disabled = current === 0; stepper.querySelector('[data-step-next]').textContent = current === steps.length - 1 ? 'Complete' : 'Next step'; };
                    stepper.querySelector('[data-step-back]')?.addEventListener('click', () => { current = Math.max(0, current - 1); render(); });
                    stepper.querySelector('[data-step-next]')?.addEventListener('click', () => { current = Math.min(steps.length - 1, current + 1); render(); });
                });

                const toastStack = document.querySelector('[data-toast-stack]');
                const showToast = (type) => { const labels = { success: 'Changes saved successfully.', error: 'Something went wrong. Try again.', warning: 'This action needs your attention.', information: 'Your export is being prepared.' }; const toast = document.createElement('div'); toast.className = `ui-toast ui-toast--${type}`; toast.innerHTML = `<strong>${type[0].toUpperCase() + type.slice(1)}</strong><span>${labels[type]}</span><button aria-label="Dismiss">×</button>`; toast.querySelector('button').addEventListener('click', () => toast.remove()); toastStack.appendChild(toast); window.setTimeout(() => toast.remove(), 4500); };
                document.querySelectorAll('[data-toast]').forEach((button) => button.addEventListener('click', () => showToast(button.dataset.toast)));

                const table = document.querySelector('[data-ui-table]');
                const rows = table ? [...table.querySelectorAll('[data-row]')] : [];
                const renderRows = (visibleRows) => rows.forEach((row) => row.hidden = !visibleRows.includes(row));
                document.querySelector('[data-table-filter]')?.addEventListener('input', (event) => { const query = event.target.value.toLowerCase(); renderRows(rows.filter((row) => row.dataset.name.includes(query) || row.dataset.role.includes(query) || row.dataset.status.includes(query))); });
                table?.querySelectorAll('[data-sort]').forEach((button) => button.addEventListener('click', () => { const key = button.dataset.sort; const sorted = [...rows].sort((a, b) => a.dataset[key].localeCompare(b.dataset[key])); const body = table.querySelector('tbody'); sorted.forEach((row) => body.appendChild(row)); }));
                document.querySelectorAll('.ui-page-button:not(:disabled)').forEach((button) => button.addEventListener('click', () => { document.querySelectorAll('.ui-page-button').forEach((item) => item.classList.remove('is-current')); if (/^\d+$/.test(button.textContent.trim())) button.classList.add('is-current'); showToast('information'); }));
                const selectionCount = document.querySelector('[data-selection-count]');
                const updateSelection = () => { selectionCount.textContent = `${document.querySelectorAll('[data-row-select]:checked').length} selected`; };
                document.querySelector('[data-select-all]')?.addEventListener('change', (event) => { document.querySelectorAll('[data-row-select]').forEach((input) => input.checked = event.target.checked); updateSelection(); });
                document.querySelectorAll('[data-row-select]').forEach((input) => input.addEventListener('change', updateSelection));

                const fileInput = document.querySelector('[data-file-input]');
                const dropzone = document.querySelector('[data-dropzone]');
                const fileList = document.querySelector('[data-file-list]');
                const renderFiles = (files) => { const allowed = ['image/png', 'image/jpeg', 'application/pdf']; fileList.innerHTML = ''; [...files].forEach((file) => { const valid = allowed.includes(file.type) && file.size <= 5 * 1024 * 1024; const item = document.createElement('span'); item.className = `ui-file-chip${valid ? '' : ' is-invalid'}`; item.textContent = valid ? `${file.name} · ${(file.size / 1024 / 1024).toFixed(1)} MB` : `${file.name} · Unsupported or over 5 MB`; fileList.appendChild(item); }); };
                fileInput?.addEventListener('change', () => renderFiles(fileInput.files));
                ['dragenter', 'dragover'].forEach((eventName) => dropzone?.addEventListener(eventName, (event) => { event.preventDefault(); dropzone.classList.add('is-dragging'); }));
                ['dragleave', 'drop'].forEach((eventName) => dropzone?.addEventListener(eventName, (event) => { event.preventDefault(); dropzone.classList.remove('is-dragging'); }));
                dropzone?.addEventListener('drop', (event) => renderFiles(event.dataTransfer.files));

                document.querySelectorAll('[data-command]').forEach((button) => button.addEventListener('click', () => document.execCommand(button.dataset.command, false)));
                document.querySelector('[data-skeleton-toggle]')?.addEventListener('click', (event) => event.currentTarget.closest('.ui-card').querySelector('[data-skeleton-target]').classList.toggle('is-loaded'));
                document.querySelectorAll('[data-calendar-view]').forEach((button) => button.addEventListener('click', () => { document.querySelectorAll('[data-calendar-view]').forEach((item) => item.classList.remove('is-active')); button.classList.add('is-active'); document.querySelector('[data-calendar-grid]').className = `ui-calendar__grid ui-calendar__grid--${button.dataset.calendarView}`; document.querySelector('[data-calendar-label]').textContent = button.dataset.calendarView === 'day' ? 'Tuesday, 20 October' : button.dataset.calendarView === 'week' ? '19–25 October 2026' : 'October 2026'; }));
                document.querySelectorAll('[data-chart-view]').forEach((button) => button.addEventListener('click', () => { document.querySelectorAll('[data-chart-view]').forEach((item) => item.classList.remove('is-active')); button.classList.add('is-active'); document.querySelector('[data-chart]').className = `ui-chart ui-chart--${button.dataset.chartView}`; }));
            })();
        </script>
    </body>
</html>
