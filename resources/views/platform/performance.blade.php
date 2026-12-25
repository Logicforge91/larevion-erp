@extends('layouts.edunexa')

@section('title', 'Performance observability')

@section('content')
    @php($summary = $dashboard['summary'])
    <div class="ex-page" style="max-width: 1320px; margin: 0 auto; padding: 28px 22px;">
        <div style="display:flex; gap:16px; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; margin-bottom:24px;">
            <div>
                <p style="margin:0 0 6px; color:#0e827b; font-size:12px; font-weight:700; letter-spacing:.12em; text-transform:uppercase;">Platform operations</p>
                <h1 style="margin:0;">Performance observability</h1>
                <p style="margin:8px 0 0; color:#5f6f7a;">Request latency, database activity, duplicate queries, and recent alerts.</p>
            </div>
            <form method="GET" action="{{ route('super-admin.performance', [], false) }}" style="display:flex; gap:8px; align-items:end;">
                <label style="display:grid; gap:4px; font-size:12px; color:#5f6f7a;">Window
                    <select name="hours" onchange="this.form.submit()" style="min-width:110px; padding:8px 10px; border:1px solid #d8e1e5; border-radius:8px;">
                        @foreach ([1, 6, 24, 72, 168] as $option)
                            <option value="{{ $option }}" @selected($dashboard['hours'] === $option)>{{ $option }} hour{{ $option === 1 ? '' : 's' }}</option>
                        @endforeach
                    </select>
                </label>
            </form>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:12px; margin-bottom:24px;">
            @foreach ([
                ['Requests', number_format($summary['requests'])],
                ['Average', $summary['average_duration_ms'].' ms'],
                ['P95', $summary['p95_duration_ms'].' ms'],
                ['Slow requests', number_format($summary['slow_requests']).' ('.$summary['slow_rate_percent'].'%)'],
                ['Error rate', $summary['error_rate_percent'].'%'],
                ['Duplicate queries', number_format($summary['duplicate_queries'])],
            ] as [$label, $value])
                <div style="padding:16px; background:#fff; border:1px solid #e2eaed; border-radius:12px; box-shadow:0 4px 16px rgba(23,75,128,.05);">
                    <div style="color:#5f6f7a; font-size:12px;">{{ $label }}</div>
                    <strong style="display:block; margin-top:7px; color:#17344c; font-size:22px;">{{ $value }}</strong>
                </div>
            @endforeach
        </div>

        <div style="display:grid; grid-template-columns:minmax(0,1.3fr) minmax(0,1fr); gap:16px; align-items:start;">
            <section style="padding:18px; background:#fff; border:1px solid #e2eaed; border-radius:12px; overflow:auto;">
                <h2 style="margin:0 0 14px; font-size:18px;">Latency by hour</h2>
                <table style="width:100%; border-collapse:collapse; font-size:13px;">
                    <thead><tr><th style="text-align:left; padding:8px 0;">Hour</th><th style="text-align:right; padding:8px 0;">Requests</th><th style="text-align:right; padding:8px 0;">Average</th><th style="text-align:right; padding:8px 0;">Slow</th></tr></thead>
                    <tbody>
                        @forelse ($dashboard['timeline'] as $point)
                            <tr><td style="padding:8px 0; border-top:1px solid #edf1f2;">{{ $point['bucket'] }}</td><td style="text-align:right; border-top:1px solid #edf1f2;">{{ number_format($point['requests']) }}</td><td style="text-align:right; border-top:1px solid #edf1f2;">{{ $point['average_duration_ms'] }} ms</td><td style="text-align:right; border-top:1px solid #edf1f2;">{{ number_format($point['slow_requests']) }}</td></tr>
                        @empty
                            <tr><td colspan="4" style="padding:18px 0; color:#5f6f7a;">No metrics recorded in this window.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <section style="padding:18px; background:#fff; border:1px solid #e2eaed; border-radius:12px; overflow:auto;">
                <h2 style="margin:0 0 14px; font-size:18px;">Duplicate query fingerprints</h2>
                @forelse ($dashboard['duplicate_queries'] as $query)
                    <div style="padding:10px 0; border-top:1px solid #edf1f2;"><code style="display:block; white-space:pre-wrap; overflow-wrap:anywhere; color:#17344c; font-size:11px;">{{ $query['signature'] }}</code><small style="color:#b25c1c;">{{ number_format($query['count']) }} executions</small></div>
                @empty
                    <p style="color:#5f6f7a;">No duplicate query fingerprints recorded.</p>
                @endforelse
            </section>
        </div>

        <section style="margin-top:16px; padding:18px; background:#fff; border:1px solid #e2eaed; border-radius:12px; overflow:auto;">
            <h2 style="margin:0 0 14px; font-size:18px;">Slowest routes</h2>
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                <thead><tr><th style="text-align:left; padding:8px 0;">Route</th><th style="text-align:right; padding:8px 0;">Requests</th><th style="text-align:right; padding:8px 0;">Average</th><th style="text-align:right; padding:8px 0;">Slow</th><th style="text-align:right; padding:8px 0;">Errors</th></tr></thead>
                <tbody>
                    @forelse ($dashboard['routes'] as $route)
                        <tr><td style="padding:8px 0; border-top:1px solid #edf1f2;"><code>{{ $route['route'] }}</code></td><td style="text-align:right; border-top:1px solid #edf1f2;">{{ number_format($route['requests']) }}</td><td style="text-align:right; border-top:1px solid #edf1f2;">{{ $route['average_duration_ms'] }} ms</td><td style="text-align:right; border-top:1px solid #edf1f2;">{{ number_format($route['slow_requests']) }}</td><td style="text-align:right; border-top:1px solid #edf1f2;">{{ number_format($route['errors']) }}</td></tr>
                    @empty
                        <tr><td colspan="5" style="padding:18px 0; color:#5f6f7a;">No route data recorded in this window.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section style="margin-top:16px; padding:18px; background:#fff; border:1px solid #e2eaed; border-radius:12px; overflow:auto;">
            <h2 style="margin:0 0 14px; font-size:18px;">Historical slow-query fingerprints</h2>
            @forelse ($dashboard['slow_queries'] as $query)
                <div style="padding:10px 0; border-top:1px solid #edf1f2;"><code style="display:block; white-space:pre-wrap; overflow-wrap:anywhere; color:#17344c; font-size:11px;">{{ $query['signature'] }}</code><small style="color:#b25c1c;">{{ number_format($query['count']) }} slow executions · {{ $query['average_duration_ms'] }} ms average</small></div>
            @empty
                <p style="color:#5f6f7a;">No slow query fingerprints recorded.</p>
            @endforelse
        </section>

        <p style="margin:14px 0 0; color:#5f6f7a; font-size:12px;">Metrics are retained for {{ $retentionDays }} days and pruned by the scheduled performance maintenance command.</p>
    </div>
@endsection
