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
                <tr><td><strong>{{ $row['name'] }}</strong></td><td><span class="ex-status ex-status--{{ $row['tone'] ?? 'blue' }}">{{ $row['status'] }}</span></td></tr>
            @empty
                <tr><td colspan="2">{!! $emptyState('No schools yet', 'Schools appear here as soon as they are onboarded to the platform.', 'school') !!}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

@elseif ($workspaceKey === 'school_owner')
    <x-edunexa.list :items="collect($payload['branches'] ?? [])->map(function ($branch) {
        return [
            'icon' => 'branch',
            'title' => $branch['name'],
            'description' => number_format($branch['students'] ?? 0) . ' students · ' . number_format($branch['applications'] ?? 0) . ' applications',
            'tone' => 'teal',
            'detailId' => $branch['detailId'] ?? null,
        ];
    })->values()->all()" emptyMessage="No campuses configured" emptyIcon="branch" />

@elseif ($workspaceKey === 'teacher')
    <x-edunexa.list :items="collect($payload['todayClasses'] ?? [])->map(function ($lesson) {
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
        <x-edunexa.list :items="collect($payload['myClasses'])->map(function ($class) {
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
    <x-edunexa.list :items="collect($payload['dueHomework'] ?? [])->map(function ($task) {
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
    <x-edunexa.list :items="collect($payload['leaveQueue'] ?? [])->map(function ($leave) {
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
        <x-edunexa.list :items="collect($payload['departments'])->map(function ($department) {
            return [
                'icon' => 'users',
                'title' => $department['name'],
                'meta' => $department['members'] . ' members',
                'tone' => 'blue',
            ];
        })->values()->all()" />
    @endif

@elseif ($workspaceKey === 'librarian')
    <x-edunexa.list :items="collect($payload['overdueList'] ?? [])->map(function ($row) {
        return [
            'icon' => 'warning',
            'title' => $row['title'],
            'description' => $row['copy'] ?? '',
            'tone' => 'red',
            'status' => ['label' => 'Overdue', 'tone' => 'danger'],
        ];
    })->values()->all()" emptyMessage="Nothing overdue" emptyIcon="book" />

@elseif ($workspaceKey === 'transport_manager')
    <x-edunexa.list :items="collect($payload['routes'] ?? [])->map(function ($row) {
        return [
            'icon' => 'branch',
            'title' => $row['title'],
            'description' => $row['copy'] ?? '',
            'meta' => $row['time'] ?? '',
            'tone' => 'teal',
        ];
    })->values()->all()" emptyMessage="No routes configured" emptyIcon="branch" />

@elseif ($workspaceKey === 'principal')
    <x-edunexa.list :items="collect($payload['classes'] ?? [])->map(function ($class) {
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
    <x-edunexa.list :items="collect($payload['activity'] ?? [])->map(function ($row) {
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
