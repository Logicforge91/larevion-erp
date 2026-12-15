@extends('layouts.edunexa')

@section('title')
Class Timetable
@endsection
@section('module-class')
erp-2026 school-admin-portal timetable-module
@endsection
@section('content')
<div class="content school-admin-content timetable-content" id="main-content" tabindex="-1" data-timetable-id="{{ $selectedTimetable?->id }}" data-academic-year-id="{{ $selectedYearId }}" data-class-id="{{ $selectedClass?->id }}" data-branch-id="{{ $selectedBranchId }}">
    <div class="timetable-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><strong>{{ $screen === 'teacher' ? 'Teacher timetable' : ($screen === 'substitution' ? 'Substitutions' : 'Class timetable') }}</strong></div>
    <section class="page-heading timetable-page-heading">
        <div><div class="eyebrow"><i></i> Timetable management</div><h1>{{ $screen === 'teacher' ? 'Teacher timetable' : ($screen === 'substitution' ? 'Substitution management' : 'Class timetable') }}</h1><p>{{ $screen === 'teacher' ? 'Review published teaching periods for your account.' : ($screen === 'substitution' ? 'Assign an eligible substitute to a published lesson.' : 'Build and publish conflict checked class schedules.') }}</p></div>
        <div class="heading-actions"><button class="btn btn-quiet" type="button" data-print-timetable>Print</button>@if ($screen === 'class' && $selectedClass && $academicYears->isNotEmpty() && $selectedTimetable?->status !== 'draft')<button class="btn btn-primary" type="button" data-generate-timetable>Generate draft</button>@endif</div>
    </section>

    <form class="timetable-context-card" method="GET" action="{{ $screen === 'teacher' ? route('school-admin.timetable.teacher') : ($screen === 'substitution' ? route('school-admin.timetable.substitution') : route('school-admin.timetable.class')) }}" data-timetable-filter>
        <div class="timetable-context-field"><label for="timetable-year">Academic year</label><select id="timetable-year" name="academic_year_id">@forelse ($academicYears as $year)<option value="{{ $year->id }}" @selected($year->id === $selectedTimetable?->academic_year_id || (! $selectedTimetable && $year->is_current))>{{ $year->name }}</option>@empty<option value="">No academic year configured</option>@endforelse</select></div>
        @if ($screen !== 'teacher')
            <div class="timetable-context-field"><label for="timetable-class">Class</label><select id="timetable-class" name="class_id">@forelse ($classes as $class)<option value="{{ $class->id }}" @selected($class->id === $selectedClass?->id)>{{ $class->name }}</option>@empty<option value="">No classes configured</option>@endforelse</select></div>
            <div class="timetable-context-field"><label for="timetable-section">Section</label><select id="timetable-section" name="section_id"><option value="">All sections</option>@foreach ($selectedClass?->sections ?? [] as $section)<option value="{{ $section->id }}" @selected($section->id === $selectedSectionId)>{{ $section->name }}</option>@endforeach</select></div>
        @else
            <div class="timetable-context-field"><label for="timetable-teacher">Teacher</label><select id="timetable-teacher" name="teacher_id">@forelse ($teachers as $teacher)<option value="{{ $teacher->id }}" @selected($teacher->id === $selectedTeacherId)>{{ $teacher->name }}</option>@empty<option value="">No teachers configured</option>@endforelse</select></div>
        @endif
        <div class="timetable-context-field"><label for="timetable-branch">Branch</label><select id="timetable-branch" name="branch_id"><option value="">School-wide</option>@foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected($branch->id === $selectedBranchId)>{{ $branch->name }}</option>@endforeach</select></div>
        <div class="timetable-week-nav"><span><small>Academic year</small><strong>{{ $academicYear }}</strong></span><button class="btn btn-quiet" type="submit">View schedule</button></div>
    </form>

    <section class="timetable-status-bar"><div><span class="timetable-status-dot"></span><span><strong data-timetable-status>{{ $selectedTimetable?->status === 'draft' ? 'Draft timetable' : ($selectedTimetable ? 'Published timetable' : 'No timetable selected') }}</strong><small data-timetable-saved>{{ $selectedTimetable ? $selectedTimetable->name.' Â· Version '.$selectedTimetable->version : 'Choose a class and generate a draft to begin.' }}</small></span></div><div class="timetable-status-actions">@if ($selectedTimetable?->status === 'draft')<button type="button" data-publish-timetable>Validate and publish</button>@elseif ($screen === 'substitution' && $selectedTimetable)<button type="button" data-open-substitution>Assign substitute</button>@endif</div></section>

    <section class="timetable-layout"><article class="module-card timetable-grid-card"><div class="timetable-grid" data-timetable-grid><div class="timetable-grid-corner"><span>Time</span></div>@foreach ($days as $day)<div class="timetable-day-heading"><strong>{{ $day }}</strong></div>@endforeach @forelse ($timeSlots as $slot)<div class="timetable-time-cell"><strong>{{ $slot['time'] }}</strong><small>{{ $slot['period'] }}</small></div>@foreach ($slot['lessons'] as $lesson)<div class="timetable-slot timetable-slot--{{ $lesson['color'] }}" data-timetable-slot><strong>{{ $lesson['subject'] ?: 'â€”' }}</strong><small>{{ $lesson['teacher'] }}</small><span>{{ $lesson['room'] }}</span></div>@endforeach @empty<div class="listing-empty"><strong>No timetable records found</strong><span>Configure periods and class subjects, then generate a draft.</span></div>@endforelse</div><div class="timetable-grid-footer"><span>Published timetables are available in student and teacher portals.</span><button type="button" data-print-timetable>Print schedule</button></div></article>
        <aside class="timetable-side-column"><article class="module-card timetable-availability-card"><div class="module-card__heading"><div><h2>Teacher availability</h2><p>Configured free periods</p></div></div><div class="timetable-availability-list">@forelse ($teacherAvailability as $teacher)<div><div class="timetable-availability-head"><span class="school-avatar">{{ $teacher['initials'] }}</span><span><strong>{{ $teacher['name'] }}</strong><small>{{ $teacher['availability'] }} available periods</small></span><b>{{ $teacher['rate'] }}</b></div></div>@empty<div class="listing-empty"><strong>No availability data</strong><span>Teachers without restrictions are treated as available.</span></div>@endforelse</div></article>
            <article class="module-card timetable-classroom-card"><div class="module-card__heading"><div><h2>Classrooms</h2><p>Configured spaces</p></div></div><div class="timetable-room-list">@forelse ($classrooms as $room)<div class="timetable-room"><span><strong>{{ $room['name'] }}</strong><small>{{ $room['type'] }} Â· {{ $room['capacity'] }}</small></span><em>{{ $room['status'] }}</em></div>@empty<div class="listing-empty"><strong>No classrooms configured</strong><span>Add rooms before generating a timetable.</span></div>@endforelse</div></article></aside>
    </section>

    <section class="timetable-conflicts module-card" id="timetable-conflicts"><div class="module-card__heading"><div><h2>Conflict validation</h2><p>Publishing requires a conflict free timetable.</p></div><span class="timetable-conflict-count">{{ count($conflicts) }} warnings</span></div><div class="timetable-conflict-list">@forelse ($conflicts as $conflict)<div><span class="timetable-conflict-icon {{ $conflict['tone'] }}">!</span><span><strong>{{ $conflict['title'] }}</strong><small>{{ $conflict['copy'] }}</small></span></div>@empty<div class="listing-empty"><strong>No timetable conflicts</strong><span>Current schedule passed validation.</span></div>@endforelse</div></section>

    @if ($screen === 'substitution' && $selectedTimetable)
        <div class="modal-backdrop" data-timetable-modal="substitution" hidden><section class="module-card" role="dialog" aria-modal="true" aria-labelledby="substitution-title"><div class="module-card__heading"><div><h2 id="substitution-title">Assign substitute teacher</h2><p>The substitute is checked against the published schedule.</p></div><button type="button" data-close-timetable-modal aria-label="Close">Ã—</button></div><form data-substitution-form><label>Lesson<select name="timetable_entry_id" required>@foreach ($substitutionEntries as $entry)<option value="{{ $entry->id }}" data-day="{{ $entry->day_of_week }}">{{ $entry->subject?->name }} Â· {{ $entry->teacher?->name }} Â· {{ $entry->period?->name }}</option>@endforeach</select></label><label>Substitute teacher<select name="substitute_teacher_id" required>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach</select></label><label>Date<input name="substitution_date" type="date" required></label><label>Reason<textarea name="reason" maxlength="1000"></textarea></label><button class="btn btn-primary" type="submit">Save substitution</button></form></section></div>
    @endif
    <div class="timetable-toast" role="status" aria-live="polite" data-timetable-toast-region></div>
</div>
<script>
    (() => {
        const root = document.querySelector('.timetable-content');
        if (!root) return;

        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

        const request = async (path, payload) => {
            const apiToken = document.querySelector('meta[name="api-token"]')?.content;
            const response = await fetch(path, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    ...(apiToken ? { 'Authorization': `Bearer ${apiToken}` } : {}),
                },
                body: JSON.stringify(payload ?? {}),
            });
            const result = await window.EdunexaUI.readApiResponse(response, 'The timetable request failed.');
            return result.data;
        };

        document.querySelectorAll('[data-print-timetable]').forEach((button) => button.addEventListener('click', () => window.print()));
        document.querySelector('[data-generate-timetable]')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            button.disabled = true;
            try {
                const data = {
                    academic_year_id: Number(root.dataset.academicYearId),
                    class_ids: [Number(root.dataset.classId)],
                    branch_id: root.dataset.branchId ? Number(root.dataset.branchId) : null,
                    name: `${document.querySelector('#timetable-class option:checked')?.textContent.trim() ?? 'Class'} timetable`,
                };
                await request('/api/v1/timetables/generate', data);
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
                button.disabled = false;
            }
        });

        document.querySelector('[data-publish-timetable]')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            const timetableId = root.dataset.timetableId;
            if (!timetableId) return;
            button.disabled = true;
            try {
                await request(`/api/v1/timetables/${timetableId}/publish`);
                toast('Timetable validated and published.', 'success');
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
                button.disabled = false;
            }
        });

        document.querySelector('[data-open-substitution]')?.addEventListener('click', () => document.querySelector('[data-timetable-modal="substitution"]')?.removeAttribute('hidden'));
        document.querySelectorAll('[data-close-timetable-modal]').forEach((button) => button.addEventListener('click', () => button.closest('[data-timetable-modal]')?.setAttribute('hidden', 'hidden')));
        const substitutionForm = document.querySelector('[data-substitution-form]');
        const updateSubstitutionDate = () => {
            const day = Number(substitutionForm?.elements.timetable_entry_id.selectedOptions[0]?.dataset.day);
            const dateInput = substitutionForm?.elements.substitution_date;
            if (!day || !dateInput) return;
            const date = new Date();
            const daysUntil = (day - (date.getDay() || 7) + 7) % 7;
            date.setDate(date.getDate() + daysUntil);
            dateInput.value = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
        };
        substitutionForm?.elements.timetable_entry_id.addEventListener('change', updateSubstitutionDate);
        updateSubstitutionDate();

        substitutionForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const payload = Object.fromEntries(new FormData(form));
            payload.timetable_entry_id = Number(payload.timetable_entry_id);
            payload.substitute_teacher_id = Number(payload.substitute_teacher_id);
            try {
                await request('/api/v1/teacher-substitutions', payload);
                toast('Substitute assigned successfully.', 'success');
                window.location.reload();
            } catch (error) {
                toast(error.message, 'error');
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') document.querySelectorAll('[data-timetable-modal]').forEach((modal) => modal.setAttribute('hidden', 'hidden'));
        });
    })();
</script>
@endsection
