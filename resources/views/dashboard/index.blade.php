@extends('layouts.edunexa')

@section('title', $workspace['label'].' dashboard')

@php
    $isPlatformWorkspace = $workspaceKey === 'platform';
    $moduleItems = collect($nav)->reject(fn ($item) => ($item['route'] ?? null) === 'dashboard')->values();
    $chartData = $payload['trend'] ?? ($payload['schoolsByStatus'] ?? []);
    $chartMax = collect($chartData)->max(fn ($point) => (float) ($point['rate'] ?? $point['count'] ?? 0)) ?: 1;
    $dashboardConfig = $dashboardConfig ?? ['layout' => 'balanced', 'kpis' => [], 'charts' => [], 'widgets' => []];
    $dashboardFilters = $dashboardFilters ?? ['date_from' => null, 'date_to' => null, 'school_id' => null, 'branch_id' => null, 'role' => null];
    $selectedKpis = $dashboardConfig['kpis'] ?? [];
    $selectedWidgets = $dashboardConfig['widgets'] ?? [];
    $selectedCharts = $dashboardConfig['charts'] ?? [];
@endphp
@section('content')
    {{-- Hero / context header --}}
    <section class="ex-hero ex-hero--role" style="--ex-accent: {{ $roleUx['accent'] ?? $workspace['accent'] ?? '#174B80' }}; --ex-accent2: {{ $roleUx['accent2'] ?? '#0E827B' }}" aria-labelledby="ex-page-title" data-cc-widget="hero-{{ $workspaceKey }}">
        <span class="ex-hero__eyebrow">
            <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $roleUx['icon'] ?? $workspace['icon'] }}"/></svg>
            {{ $isPlatformWorkspace ? ($roleUx['short'] ?? 'Platform Admin') : $workspace['label'] }} workspace · {{ $roleUx['focusLabel'] ?? 'Today' }}
        </span>
        <h1 id="ex-page-title">{{ $greeting }}, {{ explode(' ', $user->name)[0] }}</h1>
        <p class="ex-hero__line">{{ $roleUx['heroLine'] ?: $workspace['tagline'] }}</p>
        @if (! empty($workspace['scope']))<p class="ex-hero__scope"><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-shield"/></svg>{{ $workspace['scope'] }}</p>@endif
        <div class="ex-hero__chips">
            <span class="ex-chip"><svg class="icon" aria-hidden="true"><use href="#icon-school"/></svg>{{ $workspaceKey === 'platform' && ! ($payload['scope']['scoped'] ?? false) ? 'All schools' : ($school->exists ? $school->name : 'All schools') }}</span>
            @if ($isPlatformWorkspace)
                <span class="ex-chip"><svg class="icon" aria-hidden="true"><use href="#icon-shield"/></svg>Platform-wide queues</span>
            @else
                <span class="ex-chip"><svg class="icon" aria-hidden="true"><use href="#icon-branch"/></svg>{{ $branchName }}</span>
                <span class="ex-chip"><svg class="icon" aria-hidden="true"><use href="#icon-calendar"/></svg>{{ $academicYearName }}</span>
            @endif
            <span class="ex-chip"><svg class="icon" aria-hidden="true"><use href="#icon-clock"/></svg>{{ now()->format('l, d M Y') }}</span>
            <span class="ex-chip"><svg class="icon" aria-hidden="true"><use href="#icon-shield"/></svg>Verified access</span>
        </div>
        <div class="ex-hero__actions">
            @if ($primaryItem)
                <a class="ex-btn-light" href="{{ $primaryItem['href'] }}">
                    <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $primaryItem['icon'] }}"/></svg>
                    Open {{ $primaryItem['label'] }}
                </a>
            @endif
            @if ($quickActions[0] ?? null)
                <a class="ex-btn-ghostlight" href="{{ $quickActions[0]['href'] }}">
                    <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $quickActions[0]['icon'] }}"/></svg>
                    {{ $quickActions[0]['label'] }}
                </a>
            @endif
            <button class="ex-btn-ghostlight" type="button" data-cc-open-palette>
                <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-search"/></svg>
                Search modules <kbd aria-hidden="true">⌘K</kbd>
            </button>
        </div>
    </section>

    @if ($canCustomizeDashboard ?? false)
        <details class="dashboard-config-panel" data-dashboard-config>
            <summary><span><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-settings"/></svg> Configure dashboard</span><small>Choose cards, charts, widgets, layout and filters</small></summary>
            <form method="POST" action="{{ route('dashboard.configuration.update', [], false) }}" class="dashboard-config-form">
                @csrf
                @method('PATCH')
                <input type="hidden" name="workspace" value="{{ $workspaceKey }}">
                <div class="dashboard-config-grid">
                    <fieldset>
                        <legend>Layout</legend>
                        @foreach ($dashboardCatalog['layouts'] as $layoutKey => $layoutLabel)
                            <label><input type="radio" name="layout" value="{{ $layoutKey }}" @checked(($dashboardConfig['layout'] ?? 'balanced') === $layoutKey)> {{ $layoutLabel }}</label>
                        @endforeach
                    </fieldset>
                    <fieldset>
                        <legend>KPI cards</legend>
                        @foreach ($dashboardCatalog['kpis'] as $item)
                            <label><input type="checkbox" name="kpis[]" value="{{ $item['id'] }}" @checked(in_array($item['id'], $selectedKpis, true))> {{ $item['label'] }}</label>
                        @endforeach
                    </fieldset>
                    <fieldset>
                        <legend>Charts</legend>
                        @foreach ($dashboardCatalog['charts'] as $item)
                            <label><input type="checkbox" name="charts[]" value="{{ $item['id'] }}" @checked(in_array($item['id'], $selectedCharts, true))> {{ $item['label'] }}</label>
                        @endforeach
                    </fieldset>
                    <fieldset>
                        <legend>Widgets</legend>
                        @foreach ($dashboardCatalog['widgets'] as $item)
                            <label><input type="checkbox" name="widgets[]" value="{{ $item['id'] }}" @checked(in_array($item['id'], $selectedWidgets, true))> {{ $item['label'] }}</label>
                        @endforeach
                    </fieldset>
                </div>
                <fieldset class="dashboard-filter-fieldset">
                    <legend>Dashboard filters</legend>
                    <div class="dashboard-filter-grid">
                        <label><span>From</span><input type="date" name="filters[date_from]" value="{{ $dashboardFilters['date_from'] }}"></label>
                        <label><span>To</span><input type="date" name="filters[date_to]" value="{{ $dashboardFilters['date_to'] }}"></label>
                        <label><span>School</span><select name="filters[school_id]"><option value="">All schools</option>@foreach ($schoolOptions as $option)<option value="{{ $option['id'] }}" @selected((int) ($dashboardFilters['school_id'] ?? 0) === (int) $option['id'])>{{ $option['name'] }}</option>@endforeach</select></label>
                        <label><span>Branch</span><select name="filters[branch_id]"><option value="">All branches</option>@foreach ($dashboardBranchOptions as $option)<option value="{{ $option->id }}" @selected((int) ($dashboardFilters['branch_id'] ?? 0) === (int) $option->id)>{{ $option->name }}</option>@endforeach</select></label>
                        <label><span>Role</span><select name="filters[role]"><option value="">All roles</option>@foreach (['school_owner' => 'School owner', 'school_admin' => 'School admin', 'principal' => 'Principal', 'teacher' => 'Teacher', 'accountant' => 'Accountant', 'hr' => 'HR', 'librarian' => 'Librarian', 'transport_manager' => 'Transport manager', 'student' => 'Student', 'parent' => 'Parent'] as $roleKey => $roleLabel)<option value="{{ $roleKey }}" @selected(($dashboardFilters['role'] ?? null) === $roleKey)>{{ $roleLabel }}</option>@endforeach</select></label>
                    </div>
                    <small>Filters are validated against your workspace scope before dashboard queries run.</small>
                </fieldset>
                <div class="dashboard-config-actions"><button class="btn btn-primary" type="submit">Save dashboard</button><a class="btn btn-quiet" href="{{ \App\Support\WorkspaceRegistry::dashboardUrl($workspaceKey) }}">Reset view</a></div>
            </form>
        </details>
    @endif

    @if (session('status'))
        <div class="dashboard-config-status" role="status">{{ session('status') }}</div>
    @endif

    @if (in_array('quick-actions', $selectedWidgets, true) && ! empty($quickActions))
        <section class="ex-quick-actions" aria-labelledby="ex-quick-title" data-cc-widget="quick-actions-{{ $workspaceKey }}">
            <div class="ex-section__head ex-quick-actions__head">
                <div>
                    <h2 id="ex-quick-title">{{ $isPlatformWorkspace ? 'Admin' : ($roleUx['createLabel'] ?? 'Quick') }} actions</h2>
                    <p>Fastest way into your most-used {{ $isPlatformWorkspace ? 'platform' : $workspace['label'] }} tasks.</p>
                </div>
            </div>
            <div class="ex-quick-actions__grid">
                @foreach (array_slice($quickActions, 0, 4) as $action)
                    <x-edunexa.module-card
                        :icon="$action['icon'] ?? 'grid'"
                        :label="$action['label'] ?? 'Open module'"
                        :description="$workspace['label'].' quick action'"
                        :accent="$roleUx['accent'] ?? $workspace['accent'] ?? '#174B80'"
                        :primary="$loop->first"
                        :href="$action['href'] ?? '#'"
                    />
                @endforeach
            </div>
        </section>
    @endif

    @if ($workspaceKey === 'platform')
        <div class="ex-scope-banner" role="status">
            <svg class="icon" aria-hidden="true"><use href="#icon-school"/></svg>
            @if ($payload['scope']['scoped'] ?? false)
                <p><strong>School scope:</strong> headline metrics below cover <strong>{{ $payload['scope']['schoolName'] }}</strong> only. Platform queues (approvals, renewals, tickets) stay platform-wide.</p>
                <a class="ex-section__link" href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">View all schools</a>
            @else
                <p><strong>Platform-wide view:</strong> reporting across every school on EduNexa. Use the school selector in the top bar to focus this dashboard on one school.</p>
            @endif
        </div>
    @endif

    @if (count($attention) > 0)
        <x-ui.alert variant="warning" :title="count($attention) . ' item' . (count($attention) === 1 ? '' : 's') . ' need attention'">
            {{ $attention[0]['title'] }} — {{ $attention[0]['copy'] }}
            <a class="ex-section__link" href="{{ $attention[0]['href'] }}">Review now</a>
            @if (count($attention) > 1)
                <small>+ {{ count($attention) - 1 }} more in the bell menu</small>
            @endif
        </x-ui.alert>
    @endif

    @if (in_array('recents', $selectedWidgets, true))
    <section class="ex-recents" data-cc-recents hidden aria-labelledby="ex-recents-title">
        <div class="ex-section__head">
            <div>
                <h2 id="ex-recents-title">Recently used</h2>
                <p>Jump back into your last modules.</p>
            </div>
        </div>
        <div class="ex-recents__list" data-cc-recents-list></div>
    </section>
    @endif

    {{-- Key metrics (live, scoped data — never placeholders) --}}
    <section aria-label="Key metrics" data-cc-widget="metrics-{{ $workspaceKey }}">
        <div class="ex-section__head">
            <div>
                <h2>{{ $roleUx['focusLabel'] ?? 'Today' }}</h2>
                <p>Live numbers for your {{ $workspace['label'] }} workspace.</p>
            </div>
        </div>
        <div class="ex-kpis ex-kpis--{{ $dashboardConfig['layout'] ?? 'balanced' }}">
            @foreach ($metrics as $metric)
                @if (in_array($metric['detailId'] ?? '', $selectedKpis, true))
                    <x-ui.kpi
                        :icon="$metric['icon'] ?? 'grid'"
                        :value="$metric['value'] ?? '—'"
                        :label="$metric['label']"
                        :hint="$metric['hint'] ?? null"
                        :tone="$metric['tone'] ?? 'blue'"
                        :detail-id="$metric['detailId'] ?? null"
                        :animate="true"
                    />
                @endif
            @endforeach
        </div>
    </section>

    {{-- Module workspace --}}
    @if (in_array('modules', $selectedWidgets, true))
    <section class="ex-section" aria-labelledby="ex-modules-title">
        <div class="ex-section__head">
            <div>
                <h2 id="ex-modules-title">{{ $isPlatformWorkspace ? 'Admin modules' : 'Module workspace' }}</h2>
                <p>{{ $isPlatformWorkspace ? 'Your approved platform control surface, organized for fast operational access.' : 'Every enabled module for the '.$workspace['label'].' role. Access is checked again on each screen.' }}</p>
            </div>
            @if ($primaryItem)
                <a class="ex-section__link" href="{{ $primaryItem['href'] }}">Open primary module <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></a>
            @endif
        </div>
        <div class="ex-modules">
            @foreach ($moduleItems as $item)
                <x-edunexa.module-card
                    :icon="$item['icon']"
                    :label="$item['label']"
                    :description="! empty($item['primary']) ? 'Primary module for this workspace.' : 'Open in the '.$workspace['label'].' workspace.'"
                    :accent="$workspace['accent']"
                    :primary="$item['primary'] ?? false"
                    :href="$item['href']"
                />
            @endforeach
        </div>
    </section>
    @endif

    {{-- Other workspaces are useful to school roles, but distract from the platform command view. --}}
    @if (! $isPlatformWorkspace && in_array('workspaces', $selectedWidgets, true))
    <section class="ex-section" aria-labelledby="ex-workspaces-title">
        <div class="ex-section__head">
            <div>
                <h2 id="ex-workspaces-title">All {{ count($workspaces) }} EduNexa workspaces</h2>
                <p>Permission-aware roles across one product. Your current workspace is highlighted; others open their secure sign-in.</p>
            </div>
        </div>
        <div class="ex-workspaces">
            @foreach ($workspaces as $wsKey => $ws)
                @php $isCurrent = $wsKey === $workspaceKey; @endphp
                <x-edunexa.workspace-tile
                    :key="$wsKey"
                    :icon="$ws['icon']"
                    :label="$ws['label']"
                    :accent="$ws['accent']"
                    :is-current="$isCurrent"
                    :href="$isCurrent
                        ? route('dashboard', ['workspace' => $wsKey], false)
                        : route('login', ['module' => $wsKey], false)"
                />
            @endforeach
        </div>
    </section>
    @endif

    {{-- Role work panels + activity --}}
    @if (in_array('operational', $selectedWidgets, true) || in_array('activity', $selectedWidgets, true) || in_array('primary-chart', $selectedCharts, true))
    <section class="ex-section">
        <div class="ex-grid-2">
            @if (in_array('operational', $selectedWidgets, true))
            <div>
                <x-ui.card>
                    <x-slot name="header">
                        <h3>{{ $primaryItem['label'] ?? 'Workspace activity' }}</h3>
                        <p>{{ $workspaceKey === 'platform' ? (($payload['scope']['scoped'] ?? false) ? 'Recently onboarded schools — select one to rescope this dashboard.' : 'Recently onboarded schools across the platform — select a school to scope the dashboard to it.') : 'Live records scoped to your role and school context.' }}</p>
                    </x-slot>
                    @if ($primaryItem)
                        <x-slot name="actions">
                            <a class="ex-section__link" href="{{ $primaryItem['href'] }}">Open module <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></a>
                        </x-slot>
                    @endif
                    <x-slot name="body">
                        @php
    $emptyState = function (string $title, string $copy, string $icon = 'info') {
        return '<div class="ex-empty"><span class="ex-empty__icon"><svg class="icon" aria-hidden="true"><use href="#icon-'.$icon.'"/></svg></span><strong>'.e($title).'</strong><span>'.e($copy).'</span></div>';
    };
@endphp

@if ($workspaceKey === 'platform')
    <div class="ex-table-wrap">
        <table class="ex-table">
            <thead><tr><th>School</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($payload['recentSchools'] ?? [] as $row)
                <tr>
                    <td>
                        @if (! empty($row['href']))
                            <a class="ex-section__link" href="{{ $row['href'] }}"><strong>{{ $row['name'] }}</strong></a>
                        @else
                            <strong>{{ $row['name'] }}</strong>
                        @endif
                    </td>
                    <td>
                        <span class="ex-status ex-status--{{ $row['tone'] ?? 'blue' }}">{{ $row['status'] }}</span>
                        @if (($payload['scope']['schoolId'] ?? null) !== null && (int) ($payload['scope']['schoolId'] ?? 0) === (int) ($row['id'] ?? 0))
                            <span class="ex-status ex-status--blue">In scope</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="2">{!! $emptyState('No schools yet', 'Schools appear here as soon as they are onboarded to the platform.', 'school') !!}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if (! ($payload['scope']['scoped'] ?? false) && ! empty($payload['planDistribution']))
        <div style="margin-top:16px">
            <p style="margin:14px 0 4px;color:var(--ui-muted);font-size:12px;font-weight:700">SUBSCRIPTIONS BY PLAN</p>
            @foreach ($payload['planDistribution'] as $planRow)
                <div style="display:grid;gap:6px;padding:8px 2px;border-bottom:1px solid var(--ui-line)">
                    <div style="display:flex;justify-content:space-between;gap:10px"><strong style="color:var(--ui-ink);font-size:13px">{{ $planRow['label'] }}</strong><span style="color:var(--ui-muted);font-size:12px">{{ number_format($planRow['count']) }} active</span></div>
                    <div class="ex-progress" role="progressbar" aria-valuenow="{{ $planRow['count'] }}" aria-valuemin="0" aria-valuemax="{{ $planRow['max'] }}" aria-label="{{ $planRow['label'] }} subscriptions"><span style="width:{{ $planRow['percent'] }}%"></span></div>
                </div>
            @endforeach
            <p style="margin:10px 0 0;color:var(--ui-muted);font-size:12px">+{{ number_format($payload['growth']['newSchools30d'] ?? 0) }} schools onboarded in the last 30 days · {{ number_format($payload['growth']['trials'] ?? 0) }} trials running · {{ number_format($payload['growth']['pastDue'] ?? 0) }} subscriptions past due. Open <a class="ex-section__link" href="{{ route('super-admin.module', ['module' => 'subscriptions']) }}">Subscriptions</a> to act.</p>
        </div>
    @endif

@elseif ($workspaceKey === 'school_owner')
    <x-ui.list :items="collect($payload['branches'] ?? [])->map(function ($branch) {
        return [
            'icon' => 'branch',
            'title' => $branch['name'],
            'description' => number_format($branch['students'] ?? 0) . ' students · ' . number_format($branch['applications'] ?? 0) . ' applications',
            'tone' => 'teal',
            'detailId' => $branch['detailId'] ?? null,
        ];
    })->values()->all()" emptyMessage="No campuses configured" emptyIcon="branch" />

@elseif ($workspaceKey === 'teacher')
    <x-ui.list :items="collect($payload['todayClasses'] ?? [])->map(function ($lesson) {
        return [
            'icon' => 'calendar',
            'title' => $lesson['subject'],
            'description' => $lesson['class'] . ' · ' . $lesson['room'],
            'meta' => $lesson['time'],
            'tone' => $lesson['tone'] ?? 'blue',
            'status' => ['label' => 'Today', 'tone' => 'blue'],
        ];
    })->values()->all()" emptyMessage="No classes today" emptyIcon="calendar" />
    @if (! empty($payload['myClasses']))
        <p style="margin:14px 0 4px;color:var(--ui-muted);font-size:12px;font-weight:700">MY CLASSES</p>
        <x-ui.list :items="collect($payload['myClasses'])->map(function ($class) {
            return [
                'icon' => 'school',
                'title' => $class['name'],
                'description' => $class['subjects'],
                'meta' => $class['students'] . ' students',
                'tone' => $class['tone'] ?? 'blue',
            ];
        })->values()->all()" />
    @endif

@elseif ($workspaceKey === 'student')
    <x-ui.list :items="collect($payload['dueHomework'] ?? [])->map(function ($task) {
        return [
            'icon' => 'book',
            'title' => $task['title'],
            'description' => ($task['subject'] ?? '') . ' · Due ' . ($task['due'] ?? ''),
            'tone' => 'amber',
            'status' => ['label' => 'Pending', 'tone' => 'pending'],
        ];
    })->values()->all()" emptyMessage="Nothing due right now" emptyIcon="check" />
    @if (! empty($payload['courses']))
        <p style="margin:14px 0 4px;color:var(--ui-muted);font-size:12px;font-weight:700">MY COURSES</p>
        @foreach ($payload['courses'] as $course)
            <div style="display:grid;gap:6px;padding:10px 2px;border-bottom:1px solid var(--ui-line)">
                <div style="display:flex;justify-content:space-between;gap:10px"><strong style="color:var(--ui-ink);font-size:13px">{{ $course['title'] }}</strong><span style="color:var(--ui-muted);font-size:12px">{{ $course['progress'] }}%</span></div>
                <div class="ex-progress" role="progressbar" aria-valuenow="{{ $course['progress'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $course['title'] }} progress"><span style="width:{{ $course['progress'] }}%"></span></div>
            </div>
        @endforeach
    @endif

@elseif ($workspaceKey === 'parent')
    @if (($linkedStudents ?? collect())->count() > 1)
        <nav aria-label="Select child" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px">
            @foreach ($linkedStudents as $child)
                <a class="ex-status {{ $selectedStudent && $selectedStudent->id === $child->id ? 'ex-status--blue' : '' }}" href="?student_id={{ $child->id }}">{{ $child->first_name }} {{ $child->last_name }}</a>
            @endforeach
        </nav>
    @endif
    <div class="ex-table-wrap">
        <table class="ex-table">
            <thead><tr><th>Invoice</th><th>Balance</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($payload['invoices'] ?? [] as $invoice)
                <tr><td><strong>{{ $invoice['number'] }}</strong><small>{{ $invoice['amount'] ?? '' }}</small></td><td>{{ $invoice['balance'] ?? '—' }}</td><td><span class="ex-status ex-status--{{ $invoice['tone'] ?? 'warning' }}">{{ $invoice['status'] }}</span></td></tr>
            @empty
                <tr><td colspan="3">{!! $emptyState('No invoices on record', 'Fee invoices for the selected child will appear here with itemised balances.', 'calculator') !!}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

@elseif ($workspaceKey === 'accountant')
    <div class="ex-donut-row" style="margin-bottom:14px">
        <div class="ex-donut" style="--ex-pct:{{ (float) ($payload['collectionRate'] ?? 0) }}" role="img" aria-label="Collection rate {{ $payload['collectionRate'] ?? 0 }}%">
            <span class="ex-donut__hole">{{ $payload['collectionRate'] ?? 0 }}%</span>
        </div>
        <div>
            <strong style="color:var(--ui-ink);font-size:14px">Collection rate</strong>
            <p style="margin:4px 0 0;color:var(--ui-muted);font-size:12.5px;line-height:1.55">Collected fees versus billed fees for this school. Open outstanding dues to follow up balances.</p>
        </div>
    </div>
    <div class="ex-table-wrap">
        <table class="ex-table">
            <thead><tr><th>Invoice</th><th>Student</th><th>Balance</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($payload['invoices'] ?? [] as $invoice)
                <tr>
                    <td><strong>{{ $invoice['number'] }}</strong><small>{{ $invoice['total'] ?? '' }}</small></td>
                    <td>{{ $invoice['student'] }}</td>
                    <td>{{ $invoice['balance'] ?? '—' }}</td>
                    <td><span class="ex-status ex-status--{{ $invoice['tone'] ?? 'warning' }}">{{ $invoice['status'] }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4">{!! $emptyState('No invoices yet', 'Raised fee invoices will appear here with balances and payment status.', 'report') !!}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

@elseif ($workspaceKey === 'hr')
    <x-ui.list :items="collect($payload['leaveQueue'] ?? [])->map(function ($leave) {
        return [
            'icon' => 'calendar',
            'title' => $leave['who'] . ' · ' . $leave['type'],
            'description' => $leave['dates'] . (isset($leave['reason']) ? ' · ' . $leave['reason'] : ''),
            'tone' => 'amber',
            'status' => ['label' => 'Pending', 'tone' => 'pending'],
        ];
    })->values()->all()" emptyMessage="Leave queue is clear" emptyIcon="check" />
    @if (! empty($payload['departments']))
        <p style="margin:14px 0 4px;color:var(--ui-muted);font-size:12px;font-weight:700">DEPARTMENTS</p>
        <x-ui.list :items="collect($payload['departments'])->map(function ($department) {
            return [
                'icon' => 'users',
                'title' => $department['name'],
                'meta' => $department['members'] . ' members',
                'tone' => 'blue',
            ];
        })->values()->all()" />
    @endif

@elseif ($workspaceKey === 'librarian')
    <x-ui.list :items="collect($payload['overdueList'] ?? [])->map(function ($row) {
        return [
            'icon' => 'warning',
            'title' => $row['title'],
            'description' => $row['copy'] ?? '',
            'tone' => 'red',
            'status' => ['label' => 'Overdue', 'tone' => 'danger'],
        ];
    })->values()->all()" emptyMessage="Nothing overdue" emptyIcon="book" />

@elseif ($workspaceKey === 'transport_manager')
    <x-ui.list :items="collect($payload['routes'] ?? [])->map(function ($row) {
        return [
            'icon' => 'branch',
            'title' => $row['title'],
            'description' => $row['copy'] ?? '',
            'meta' => $row['time'] ?? '',
            'tone' => 'teal',
        ];
    })->values()->all()" emptyMessage="No routes configured" emptyIcon="branch" />

@elseif ($workspaceKey === 'principal')
    <x-ui.list :items="collect($payload['classes'] ?? [])->map(function ($class) {
        return [
            'icon' => 'graduation',
            'title' => $class['name'],
            'description' => $class['sections'] . ' sections',
            'meta' => number_format($class['students'] ?? 0) . ' students',
            'tone' => 'green',
        ];
    })->values()->all()" emptyMessage="No classes yet" emptyIcon="graduation" />

@else
    {{-- school_admin and any future workspace: latest applications / records --}}
    <x-ui.timeline :items="collect($payload['activity'] ?? [])->map(function ($row) {
        return [
            'icon' => $row['icon'] ?? 'report',
            'title' => $row['title'],
            'description' => $row['copy'] ?? '',
            'meta' => $row['time'] ?? '',
            'tone' => $row['tone'] ?? 'blue',
            'detailId' => $row['detailId'] ?? null,
        ];
    })->values()->all()" emptyMessage="No recent records" emptyIcon="report" />
@endif
                    </x-slot>
                </x-ui.card>
            </div>

            @endif

            <div>
                @if (in_array('primary-chart', $selectedCharts, true) && ! empty($chartData))
                    <x-ui.card class="mb-4">
                        <x-slot name="header">
                            <h3>{{ $workspaceKey === 'platform' ? 'Schools by status' : 'Attendance trend' }}</h3>
                            <p>{{ $workspaceKey === 'platform' ? (($payload['scope']['scoped'] ?? false) ? 'Selected school only.' : 'Platform-wide school lifecycle counts.') : 'Last five recorded days (present rate).' }}</p>
                        </x-slot>
                        <x-slot name="body">
                            <div class="ex-chart" role="img" aria-label="Bar chart: {{ collect($chartData)->map(fn ($p) => ($p['label'] ?? $p['status'] ?? '').': '.($p['rate'] ?? $p['count'] ?? 0))->implode(', ') }}">
                                @foreach ($chartData as $point)
                                    @php $value = (float) ($point['rate'] ?? $point['count'] ?? 0); $height = $value > 0 ? max(4, round(($value / $chartMax) * 100)) : 0; @endphp
                                    <div class="ex-chart__col">
                                        <span class="ex-chart__value">{{ rtrim(rtrim(number_format($value, 1), '0'), '.') }}{{ $workspaceKey === 'platform' ? '' : '%' }}</span>
                                        <div class="ex-chart__bar-wrap"><div class="ex-chart__bar {{ $value <= 0 ? 'is-zero' : '' }}" style="height: {{ $height }}%"></div></div>
                                        <span class="ex-chart__label">{{ $point['label'] ?? $point['status'] ?? '' }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </x-slot>
                    </x-ui.card>
                @endif

                @if (in_array('activity', $selectedWidgets, true))
                <x-ui.card>
                    <x-slot name="header">
                        <h3>Recent activity</h3>
                        <p>Latest updates visible to your workspace.</p>
                    </x-slot>
                    <x-slot name="body">
                        <x-ui.list>
                            @forelse ($activity as $row)
                                <x-ui.list-item
                                    :icon="$row['icon'] ?? 'bell'"
                                    :title="$row['title']"
                                    :description="$row['copy'] ?? ''"
                                    :meta="$row['time'] ?? ''"
                                    :tone="$row['tone'] ?? 'blue'"
                                />
                            @empty
                                <x-ui.empty-state
                                    icon="bell"
                                    title="No recent activity"
                                    description="Activity will appear here as records are created, submitted and approved in this workspace."
                                />
                            @endforelse
                        </x-ui.list>
                    </x-slot>
                </x-ui.card>
                @endif
            </div>
        </div>
    </section>
@endif
@endsection
