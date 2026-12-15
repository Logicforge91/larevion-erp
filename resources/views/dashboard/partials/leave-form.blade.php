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
@vite('resources/js/dashboard.js')
