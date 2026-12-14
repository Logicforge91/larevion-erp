<form class="portal-form" action="{{ url('/api/v1/attendance/leaves') }}" method="post" id="leave-request">
    @csrf
    @if ($role === 'parent')
        <input type="hidden" name="student_id" value="{{ $selectedStudentId }}">
    @else
        <input type="hidden" name="employee_id" value="{{ $user->getKey() }}">
    @endif
    <label>Leave type<select name="leave_type">@foreach ($types as $type)<option>{{ $type }}</option>@endforeach</select></label>
    <label>From date<input type="date" name="starts_on" required></label>
    <label>To date<input type="date" name="ends_on" required></label>
    <label>Reason<textarea name="reason" rows="3" maxlength="2000" required></textarea></label>
    <button class="portal-primary-button" @disabled($role === 'parent' && ! $selectedStudentId)>Submit request</button>
    <p role="status" aria-live="polite"></p>
</form>
<script>
    document.getElementById('leave-request').addEventListener('submit', async function (event) {
        event.preventDefault();
        const button = this.querySelector('button');
        const status = this.querySelector('[role="status"]');
        if (button.disabled) return;
        button.disabled = true;
        try {
            const headers = {Accept: 'application/json'};
            const token = document.querySelector('meta[name="api-token"]').content;
            if (token) headers.Authorization = 'Bearer ' + token;
            const response = await fetch(this.action, {method: 'POST', headers, body: new FormData(this)});
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Request failed.');
            this.reset();
            window.location.reload();
        } catch (error) {
            status.textContent = error.message;
            button.disabled = false;
        }
    });
</script>
