<section class="module-card approval-workflows-panel">
    <div class="module-card__heading">
        <div>
            <p class="eyebrow">Workflow builder</p>
            <h2>Configure an approval workflow</h2>
            <p>Use sequential stages and choose the role, user, permission or reporting manager responsible at each stage.</p>
        </div>
        <x-ui.badge status="information">{{ count($workflowModules) }} supported modules</x-ui.badge>
    </div>

    <form class="module-form" method="POST" action="{{ route('approval-workflows.store') }}" data-approval-workflow-form>
        @csrf
        <div class="module-form-grid">
            <label class="module-form-field"><span>Workflow name</span><input type="text" name="name" maxlength="150" required placeholder="High-value expense approval"></label>
            <label class="module-form-field"><span>Module</span><select name="module" required>@foreach ($workflowModules as $moduleKey => $moduleLabel)<option value="{{ $moduleKey }}">{{ $moduleLabel }}</option>@endforeach</select></label>
            <label class="module-form-field module-form-field--wide"><span>Description</span><textarea name="description" rows="2" maxlength="2000" placeholder="Explain when this workflow should be used."></textarea></label>
            <label class="module-form-field module-form-field--checkbox"><input type="checkbox" name="is_active" value="1" checked><span>Activate workflow immediately</span></label>
        </div>

        <div class="module-card__heading approval-workflows-panel__stages-heading">
            <div><h3>Approval stages</h3><p>Stages run in order. A stage can require more than one approval.</p></div>
            <button class="ui-button ui-button--outline" type="button" data-add-approval-stage>Add stage</button>
        </div>
        <div class="approval-workflow-stages" data-approval-stages>
            <div class="approval-workflow-stage" data-approval-stage>
                <div class="approval-workflow-stage__number">01</div>
                <div class="module-form-grid approval-workflow-stage__fields">
                    <label class="module-form-field"><span>Stage name</span><input type="text" name="stages[0][name]" maxlength="150" required value="Initial review"></label>
                    <label class="module-form-field"><span>Approver type</span><select name="stages[0][approver_type]"><option value="role">Role</option><option value="user">Specific user</option><option value="permission">Permission holder</option><option value="manager">Reporting manager</option></select></label>
                    <label class="module-form-field"><span>Approver value</span><input list="workflow-approver-values" type="text" name="stages[0][approver_value]" maxlength="150" required value="principal" placeholder="principal or permissions.approve"></label>
                    <label class="module-form-field"><span>Minimum approvals</span><input type="number" name="stages[0][minimum_approvals]" min="1" max="100" value="1"></label>
                    <label class="module-form-field"><span>SLA (hours)</span><input type="number" name="stages[0][sla_hours]" min="1" max="8760" placeholder="48"></label>
                </div>
                <button class="ui-button ui-button--icon approval-workflow-stage__remove" type="button" data-remove-approval-stage aria-label="Remove stage" disabled>×</button>
            </div>
        </div>
        <div class="module-form-actions"><button class="ui-button ui-button--primary" type="submit">Save workflow</button></div>
        <datalist id="workflow-approver-values">@foreach ($workflowRoles as $workflowRole)<option value="{{ $workflowRole->slug }}">{{ $workflowRole->name }} role</option>@endforeach @foreach ($workflowUsers as $workflowUser)<option value="{{ $workflowUser->id }}">{{ $workflowUser->name }} · {{ $workflowUser->email }}</option>@endforeach</datalist>
    </form>
</section>

<section class="module-card super-admin-listing">
    <div class="module-card__heading"><div><h2>Configured workflows</h2><p>Active workflows are selected by module, school and tenant scope. New requests use the most specific active match.</p></div><span class="listing-live-indicator"><span></span> Live configuration</span></div>
    <div class="super-admin-table-wrap">
        <table class="data-table super-admin-table">
            <thead><tr><th>Workflow</th><th>Module</th><th>Scope</th><th>Stages</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($workflowRows as $workflow)
                <tr>
                    <td><strong>{{ $workflow->name }}</strong><small>Version {{ $workflow->version }} · {{ $workflow->created_at?->format('d M Y') }}</small></td>
                    <td>{{ $workflowModules[$workflow->module] ?? ucfirst($workflow->module) }}</td>
                    <td>{{ $workflow->school?->name ?: ($workflow->tenant?->name ?: 'All workspaces') }}</td>
                    <td><div class="operations-row-actions operations-row-actions--stacked">@foreach ($workflow->stages as $stage)<span><strong>{{ $stage->position }}. {{ $stage->name }}</strong><small>{{ ucfirst($stage->approver_type) }}: {{ $stage->approver_value }} · {{ $stage->minimum_approvals }} approval(s)</small></span>@endforeach</div></td>
                    <td><x-ui.badge :status="$workflow->is_active ? 'active' : 'inactive'">{{ $workflow->is_active ? 'Active' : 'Inactive' }}</x-ui.badge></td>
                    <td>@if ($workflow->is_active)<form method="POST" action="{{ route('approval-workflows.destroy', ['id' => $workflow->id]) }}" data-confirm="Deactivate {{ $workflow->name }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Deactivate</button></form>@else<span class="text-sm text-[var(--ui-muted)]">Retained for history</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="listing-empty"><strong>No approval workflows configured</strong><span>Create the first workflow above to start routing requests.</span></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

@push('scripts')
<script>
    (() => {
        const stages = document.querySelector('[data-approval-stages]');
        const addButton = document.querySelector('[data-add-approval-stage]');
        if (!stages || !addButton) return;
        const renumber = () => stages.querySelectorAll('[data-approval-stage]').forEach((stage, index) => {
            stage.querySelector('.approval-workflow-stage__number').textContent = String(index + 1).padStart(2, '0');
            stage.querySelectorAll('[name]').forEach((input) => input.name = input.name.replace(/stages\[\d+\]/, `stages[${index}]`));
            stage.querySelector('[data-remove-approval-stage]').disabled = stages.children.length === 1;
        });
        addButton.addEventListener('click', () => {
            if (stages.children.length >= 20) return;
            const clone = stages.children[0].cloneNode(true);
            clone.querySelectorAll('input').forEach((input) => input.value = input.type === 'number' ? (input.name.includes('minimum') ? '1' : '') : '');
            clone.querySelector('select').value = 'role';
            clone.querySelector('input[name*="[name]"]').value = '';
            clone.querySelector('input[name*="[approver_value]"]').value = '';
            clone.querySelector('[data-remove-approval-stage]').disabled = false;
            stages.appendChild(clone);
            renumber();
        });
        stages.addEventListener('click', (event) => {
            if (event.target.closest('[data-remove-approval-stage]') && stages.children.length > 1) {
                event.target.closest('[data-approval-stage]').remove();
                renumber();
            }
        });
    })();
</script>
@endpush
