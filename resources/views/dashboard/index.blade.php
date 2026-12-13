@extends('layouts.edunexa')

@section('title', $workspace['label'].' dashboard')

@php
    $toneMap = [
        'blue' => '#174B80', 'teal' => '#0E827B', 'green' => '#16794B',
        'orange' => '#9A6700', 'amber' => '#9A6700', 'purple' => '#5B4DB8',
        'red' => '#B42318', 'cyan' => '#0E7490', 'pink' => '#BE3455',
    ];
    $moduleItems = collect($nav)->reject(fn ($item) => ($item['route'] ?? null) === 'dashboard')->values();
    $chartData = $payload['trend'] ?? ($payload['schoolsByStatus'] ?? []);
    $chartMax = collect($chartData)->max(fn ($point) => (float) ($point['rate'] ?? $point['count'] ?? 0)) ?: 1;
@endphp

@section('content')
    {{-- Hero / context header --}}
    <section class="ex-hero" aria-labelledby="ex-page-title">
        <span class="ex-hero__eyebrow">
            <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $workspace['icon'] }}"/></svg>
            {{ $workspace['label'] }} workspace
        </span>
        <h1 id="ex-page-title">{{ $greeting }}, {{ explode(' ', $user->name)[0] }}</h1>
        <p>{{ $workspace['tagline'] }}. {{ $workspace['scope'] }}</p>
        <div class="ex-hero__chips">
            <span class="ex-chip"><svg class="icon" aria-hidden="true"><use href="#icon-school"/></svg>{{ $school->exists ? $school->name : 'All schools' }}</span>
            <span class="ex-chip"><svg class="icon" aria-hidden="true"><use href="#icon-branch"/></svg>{{ $branchName }}</span>
            <span class="ex-chip"><svg class="icon" aria-hidden="true"><use href="#icon-calendar"/></svg>{{ $academicYearName }}</span>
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
        </div>
    </section>

    @if (count($attention) > 0)
        <x-edunexa.alert variant="warning" :title="count($attention) . ' item' . (count($attention) === 1 ? '' : 's') . ' need attention'">
            {{ $attention[0]['title'] }} — {{ $attention[0]['copy'] }}
            <a class="ex-section__link" href="{{ $attention[0]['href'] }}">Review now</a>
        </x-edunexa.alert>
    @endif

    {{-- Key metrics (live, scoped data — never placeholders) --}}
    <section aria-label="Key metrics">
        <div class="ex-kpis">
            @forelse ($metrics as $metric)
                <x-edunexa.kpi
                    :icon="$metric['icon'] ?? 'grid'"
                    :value="$metric['value'] ?? '—'"
                    :label="$metric['label']"
                    :hint="$metric['hint'] ?? null"
                    :tone="$metric['tone'] ?? 'blue'"
                    :detail-id="$metric['detailId'] ?? null"
                    :animate="true"
                />
            @empty
                <x-edunexa.kpi
                    icon="grid"
                    value="—"
                    label="No metrics yet"
                    hint="Metrics appear as soon as records exist in this workspace."
                    tone="blue"
                />
            @endforelse
        </div>
    </section>

    {{-- Module workspace --}}
    <section class="ex-section" aria-labelledby="ex-modules-title">
        <div class="ex-section__head">
            <div>
                <h2 id="ex-modules-title">Module workspace</h2>
                <p>Every enabled module for the {{ $workspace['label'] }} role. Access is checked again on each screen.</p>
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

    {{-- All 11 workspaces --}}
    <section class="ex-section" aria-labelledby="ex-workspaces-title">
        <div class="ex-section__head">
            <div>
                <h2 id="ex-workspaces-title">All 11 EduNexa workspaces</h2>
                <p>One product, eleven permission-aware roles. Your current workspace is highlighted; others open their secure sign-in.</p>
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
                        ? route('dashboard.workspace', ['workspace' => $wsKey], false)
                        : route($ws['legacy_login'], [], false)"
                />
            @endforeach
        </div>
    </section>

    {{-- Role work panels + activity --}}
    <section class="ex-section">
        <div class="ex-grid-2">
            <div>
                <x-edunexa.card>
                    <x-slot name="header">
                        <h3>{{ $primaryItem['label'] ?? 'Workspace activity' }}</h3>
                        <p>Live records scoped to your role and school context.</p>
                    </x-slot>
                    @if ($primaryItem)
                        <x-slot name="actions">
                            <a class="ex-section__link" href="{{ $primaryItem['href'] }}">Open module <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></a>
                        </x-slot>
                    @endif
                    <x-slot name="body">
                        @include('dashboard.partials.role-panel', [
                            'workspaceKey' => $workspaceKey,
                            'payload' => $payload,
                            'toneMap' => $toneMap,
                            'selectedStudent' => $selectedStudent,
                            'linkedStudents' => $linkedStudents,
                        ])
                    </x-slot>
                </x-edunexa.card>
            </div>

            <div>
                @if (! empty($chartData))
                    <x-edunexa.card class="mb-4">
                        <x-slot name="header">
                            <h3>{{ $workspaceKey === 'platform' ? 'Schools by status' : 'Attendance trend' }}</h3>
                            <p>{{ $workspaceKey === 'platform' ? 'Platform-wide school lifecycle counts.' : 'Last five recorded days (present rate).' }}</p>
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
                    </x-edunexa.card>
                @endif

                <x-edunexa.card>
                    <x-slot name="header">
                        <h3>Recent activity</h3>
                        <p>Latest updates visible to your workspace.</p>
                    </x-slot>
                    <x-slot name="body">
                        <x-edunexa.list>
                            @forelse ($activity as $row)
                                <x-edunexa.list-item
                                    :icon="$row['icon'] ?? 'bell'"
                                    :title="$row['title']"
                                    :description="$row['copy'] ?? ''"
                                    :meta="$row['time'] ?? ''"
                                    :tone="$row['tone'] ?? 'blue'"
                                />
                            @empty
                                <x-edunexa.empty-state
                                    icon="bell"
                                    title="No recent activity"
                                    description="Activity will appear here as records are created, submitted and approved in this workspace."
                                />
                            @endforelse
                        </x-edunexa.list>
                    </x-slot>
                </x-edunexa.card>
            </div>
        </div>
    </section>
@endsection