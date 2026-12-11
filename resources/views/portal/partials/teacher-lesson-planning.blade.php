<main class="portal-content" id="portal-main-content" tabindex="-1">
    <div class="portal-breadcrumb"><a href="{{ route('teacher.portal') }}">Teacher Portal</a><i>/</i><strong>Lesson planning</strong></div>
    <section class="portal-screen-heading"><div><span class="portal-eyebrow">Plan · teach · review</span><h1>Lesson planning</h1><p>{{ $screenMeta['description'] }}</p></div><button class="portal-primary-button" type="button" data-teacher-open-plan-form><svg class="icon icon-sm"><use href="#icon-plus"/></svg>Add lesson plan</button></section>
    <section class="portal-panel" id="teacher-plan-form-panel" hidden><div class="portal-panel-heading"><div><span class="portal-eyebrow">New plan</span><h2>Add lesson plan</h2></div><button class="portal-row-button" type="button" data-teacher-close-plan-form>Close</button></div><form class="portal-form" data-teacher-plan-form><label><span>Assigned class and subject</span><select name="context" required><option value="">Select an assigned subject</option>@foreach ($data['contexts'] ?? [] as $context)<option value="{{ $context['class_id'] }}:{{ $context['subject_id'] }}" data-academic-year="{{ $context['academic_year_id'] }}">{{ $context['class'] }} · {{ $context['subject'] }}</option>@endforeach</select></label><div class="portal-form-grid"><label><span>Lesson title</span><input name="title" required maxlength="200" placeholder="Lesson title"></label><label><span>Plan date</span><input name="plan_date" type="date" required value="{{ now()->toDateString() }}"></label></div><label><span>Objectives</span><textarea name="objectives" rows="2" maxlength="10000"></textarea></label><label><span>Activities and resources</span><textarea name="activities" rows="3" maxlength="10000"></textarea></label><div class="portal-inline-actions"><button class="portal-outline-button" type="button" data-teacher-close-plan-form>Cancel</button><button class="portal-primary-button" type="submit">Save draft <svg class="icon icon-sm"><use href="#icon-check"/></svg></button></div></form></section>
    <section class="portal-detail-grid"><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">This week</span><h2>Lesson calendar</h2></div><button class="portal-text-button" type="button" data-portal-toast="Full lesson calendar opened">Full calendar <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button></div><div class="portal-plan-list">@forelse ($data['plans'] as $plan)<div><span class="portal-event-date portal-event-date--{{ $plan['tone'] }}"><strong>{{ explode(' ', $plan['date'])[0] }}</strong><small>{{ explode(' ', $plan['date'])[1] }}</small></span><span><strong>{{ $plan['lesson'] }}</strong><small>{{ $plan['class'] }} · {{ $plan['progress'] }}</small></span><button class="portal-row-button" type="button" data-portal-toast="Lesson plan opened">Open</button></div>@empty<div class="portal-empty-state"><strong>No lesson plans</strong><span>Upcoming lesson plans will appear here.</span></div>@endforelse</div></article><article class="portal-panel"><div class="portal-panel-heading"><div><span class="portal-eyebrow">Syllabus</span><h2>Completion progress</h2></div></div><div class="portal-syllabus-list">@forelse ($data['syllabus'] as $unit)<div><span><strong>{{ $unit['name'] }}</strong><small>{{ $unit['completed'] }}</small></span><b>{{ $unit['progress'] }}%</b><i><em style="width: {{ $unit['progress'] }}%"></em></i></div>@empty<div class="portal-empty-state"><strong>No syllabus progress</strong><span>Assigned curriculum progress will appear here.</span></div>@endforelse</div></article></section>
</main>
<script>
    (() => {
        const panel = document.querySelector('#teacher-plan-form-panel');
        const form = document.querySelector('[data-teacher-plan-form]');
        const open = document.querySelector('[data-teacher-open-plan-form]');
        const close = document.querySelectorAll('[data-teacher-close-plan-form]');
        const toast = (message) => {
            const node = document.createElement('div');
            node.className = 'portal-toast';
            node.textContent = message;
            document.body.appendChild(node);
            window.setTimeout(() => node.remove(), 2600);
        };
        open?.addEventListener('click', () => { if (panel) panel.hidden = false; form?.querySelector('select, input')?.focus(); });
        close.forEach((button) => button.addEventListener('click', () => { if (panel) panel.hidden = true; }));
        form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submit = form.querySelector('[type="submit"]');
            const context = form.elements.context.value.split(':');
            const selected = form.elements.context.selectedOptions[0];
            if (context.length !== 2 || !selected?.dataset.academicYear) {
                toast('Select an assigned class and subject.');
                return;
            }
            const payload = {
                academic_year_id: Number(selected.dataset.academicYear),
                academic_class_id: Number(context[0]),
                subject_id: Number(context[1]),
                title: form.elements.title.value,
                plan_date: form.elements.plan_date.value,
                objectives: form.elements.objectives.value || null,
                activities: form.elements.activities.value || null,
                status: 'draft',
            };
            submit.disabled = true;
            try {
                const token = document.querySelector('meta[name="api-token"]')?.content;
                const response = await fetch('/api/v1/lesson-plans', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(token ? { Authorization: 'Bearer ' + token } : {}) },
                    body: JSON.stringify(payload),
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Unable to save lesson plan.');
                toast('Lesson plan saved.');
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                toast(error.message);
                submit.disabled = false;
            }
        });
    })();
</script>
