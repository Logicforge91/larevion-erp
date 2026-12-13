@php
    $payrollEmployees = $payrollEmployees ?? collect();
    $payrollStructures = $payrollStructures ?? collect();
    $payrollRuns = $payrollRuns ?? collect();
    $payrollPayslips = $payrollPayslips ?? collect();
    $payrollSelectedPayslip = $payrollSelectedPayslip ?? null;
    $activeStructureByUser = $payrollStructures->where('status', \App\Models\SalaryStructure::STATUS_ACTIVE)->keyBy('user_id');
@endphp

@if ($screen === 'salary-structure')
<section class="module-card operations-form-card" id="payroll-salary-structure-form">
    <div class="module-card__heading"><div><h2>Assign salary structure</h2><p>Assigning a new structure supersedes the employee's previous active structure for {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.payroll.structures.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Employee</span><select name="user_id" required><option value="">Select employee</option>@foreach($payrollEmployees as $employee)<option value="{{ $employee->id }}" @selected((string) old('user_id') === (string) $employee->id)>{{ $employee->name }} ({{ ucfirst(str_replace('_', ' ', $employee->role)) }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Basic salary</span><input name="basic_salary" type="number" min="0" step="0.01" value="{{ old('basic_salary') }}" required></label>
            <label class="operations-field"><span>Effective from</span><input name="effective_from" type="date" value="{{ old('effective_from', now()->toDateString()) }}" required></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
            @for($i = 0; $i < 3; $i++)
                <label class="operations-field"><span>Allowance {{ $i + 1 }} name</span><input name="allowance_name[]" value="{{ old('allowance_name.'.$i) }}" maxlength="120"></label>
                <label class="operations-field"><span>Allowance {{ $i + 1 }} amount</span><input name="allowance_amount[]" type="number" min="0" step="0.01" value="{{ old('allowance_amount.'.$i) }}"></label>
                <label class="operations-field"><span>Deduction {{ $i + 1 }} name</span><input name="deduction_name[]" value="{{ old('deduction_name.'.$i) }}" maxlength="120"></label>
                <label class="operations-field"><span>Deduction {{ $i + 1 }} amount</span><input name="deduction_amount[]" type="number" min="0" step="0.01" value="{{ old('deduction_amount.'.$i) }}"></label>
            @endfor
        </div>
        <div class="operations-form-footer"><span>Gross = basic + allowances. Net = gross − deductions.</span><button class="ui-button ui-button--primary" type="submit">Assign structure</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Salary structures</h2><p>{{ $payrollStructures->count() }} structures on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Basic</th><th>Allowances</th><th>Deductions</th><th>Effective</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($payrollStructures as $structure)
            <tr>
                <td><strong>{{ $structure->user?->name ?: '—' }}</strong><small>{{ ucfirst(str_replace('_', ' ', (string) $structure->user?->role)) }}</small></td>
                <td>{{ number_format((float) $structure->basic_salary, 2) }}</td>
                <td>{{ number_format($structure->allowancesTotal(), 2) }}<small>{{ collect($structure->allowanceLines())->pluck('name')->implode(', ') }}</small></td>
                <td>{{ number_format($structure->deductionsTotal(), 2) }}<small>{{ collect($structure->deductionLines())->pluck('name')->implode(', ') }}</small></td>
                <td>{{ $structure->effective_from?->format('d M Y') }}{{ $structure->effective_to ? ' → '.$structure->effective_to->format('d M Y') : '' }}</td>
                <td>{{ ucfirst($structure->status) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.payroll.structures.update', ['structure' => $structure->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Basic salary<input name="basic_salary" type="number" min="0" step="0.01" value="{{ $structure->basic_salary }}" required></label>
                            <label>Effective from<input name="effective_from" type="date" value="{{ $structure->effective_from?->format('Y-m-d') }}"></label>
                            @for($i = 0; $i < 3; $i++)
                                <label>Allowance {{ $i + 1 }} name<input name="allowance_name[]" value="{{ $structure->allowanceLines()[$i]['name'] ?? '' }}" maxlength="120"></label>
                                <label>Allowance {{ $i + 1 }} amount<input name="allowance_amount[]" type="number" min="0" step="0.01" value="{{ $structure->allowanceLines()[$i]['amount'] ?? '' }}"></label>
                                <label>Deduction {{ $i + 1 }} name<input name="deduction_name[]" value="{{ $structure->deductionLines()[$i]['name'] ?? '' }}" maxlength="120"></label>
                                <label>Deduction {{ $i + 1 }} amount<input name="deduction_amount[]" type="number" min="0" step="0.01" value="{{ $structure->deductionLines()[$i]['amount'] ?? '' }}"></label>
                            @endfor
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="operations-empty"><strong>No salary structures yet</strong><span>Assign the first structure using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'payroll-run')
<section class="module-card operations-form-card" id="payroll-payroll-run-form">
    <div class="module-card__heading"><div><h2>Create payroll run</h2><p>One run per month. Generate payslips from active salary structures, then approve and mark paid.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.payroll.runs.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Year</span><input name="period_year" type="number" min="2000" max="2100" value="{{ old('period_year', now()->year) }}" required></label>
            <label class="operations-field"><span>Month</span><select name="period_month" required>@for($m = 1; $m <= 12; $m++)<option value="{{ $m }}" @selected((int) old('period_month', now()->month) === $m)>{{ now()->setMonth($m)->format('F') }}</option>@endfor</select></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Only employees with an active structure effective in the period are paid.</span><button class="ui-button ui-button--primary" type="submit">Create run</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Payroll runs</h2><p>{{ $payrollRuns->count() }} runs on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Period</th><th>Employees</th><th>Gross</th><th>Deductions</th><th>Net</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($payrollRuns as $run)
            <tr>
                <td><strong>{{ $run->period_label }}</strong></td><td>{{ $run->employee_count }}</td>
                <td>{{ number_format((float) $run->gross_total, 2) }}</td><td>{{ number_format((float) $run->deductions_total, 2) }}</td><td>{{ number_format((float) $run->net_total, 2) }}</td>
                <td>{{ ucfirst($run->status) }}</td>
                <td>
                    @if($run->status === \App\Models\PayrollRun::STATUS_DRAFT)
                        <form method="POST" action="{{ route('school-admin.payroll.runs.generate', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Generate payslips</button></form>
                        <form method="POST" action="{{ route('school-admin.payroll.runs.cancel', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @elseif($run->status === \App\Models\PayrollRun::STATUS_GENERATED)
                        <form method="POST" action="{{ route('school-admin.payroll.runs.approve', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Approve</button></form>
                        <form method="POST" action="{{ route('school-admin.payroll.runs.cancel', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @elseif($run->status === \App\Models\PayrollRun::STATUS_APPROVED)
                        <form method="POST" action="{{ route('school-admin.payroll.runs.pay', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<input name="payment_reference" placeholder="Payment reference" maxlength="120"><button class="operations-row-button" type="submit">Mark paid</button></form>
                    @else
                        <span>{{ ucfirst($run->status) }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="operations-empty"><strong>No payroll runs yet</strong><span>Create the first run using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'deductions')
<section class="module-card operations-list-card" id="payroll-deductions-form">
    <div class="module-card__heading"><div><h2>Deductions</h2><p>Deduction lines recorded on generated payslips.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Period</th><th>Component</th><th>Amount</th><th>Payslip status</th></tr></thead><tbody>
        @php($deductionRows = $payrollPayslips->flatMap(fn ($payslip) => collect($payslip->lines ?? [])->where('type', 'deduction')->map(fn ($line) => ['employee' => $payslip->employee_name, 'period' => $payslip->payrollRun?->period_label, 'name' => $line['name'], 'amount' => $line['amount'], 'status' => $payslip->status])))
        @forelse($deductionRows as $row)
            <tr><td>{{ $row['employee'] }}</td><td>{{ $row['period'] ?: '—' }}</td><td>{{ $row['name'] }}</td><td>{{ number_format((float) $row['amount'], 2) }}</td><td>{{ ucfirst($row['status']) }}</td></tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No deductions yet</strong><span>Generate a payroll run to see deduction lines.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'approvals')
<section class="module-card operations-list-card" id="payroll-approvals-form">
    <div class="module-card__heading"><div><h2>Awaiting approval</h2><p>Generated runs waiting for approval before payment.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Period</th><th>Employees</th><th>Net total</th><th>Generated</th><th>Actions</th></tr></thead><tbody>
        @forelse($payrollRuns->where('status', \App\Models\PayrollRun::STATUS_GENERATED) as $run)
            <tr>
                <td><strong>{{ $run->period_label }}</strong></td><td>{{ $run->employee_count }}</td><td>{{ number_format((float) $run->net_total, 2) }}</td>
                <td>{{ $run->generated_at?->format('d M Y') ?: '—' }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.payroll.runs.approve', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Approve run</button></form>
                    <a class="operations-row-button" href="{{ route('school-admin.operations.screen', ['module' => 'payroll', 'screen' => 'payroll-run']) }}">Open run</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>Nothing awaiting approval</strong><span>Generated payroll runs will appear here.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'payslip')
<section class="module-card operations-form-card" id="payroll-payslip-form">
    <div class="module-card__heading"><div><h2>View payslip</h2><p>Select a payslip to see its itemised lines.</p></div></div>
    <form class="operations-form" method="GET" action="{{ route('school-admin.operations.screen', ['module' => 'payroll', 'screen' => 'payslip']) }}">
        <div class="operations-field-grid">
            <label class="operations-field"><span>Payslip</span><select name="payslip_id" onchange="this.form.submit()"><option value="">Select payslip</option>@foreach($payrollPayslips as $payslip)<option value="{{ $payslip->id }}" @selected($payrollSelectedPayslip && (int) $payrollSelectedPayslip->id === (int) $payslip->id)>{{ $payslip->employee_name }} — {{ $payslip->payrollRun?->period_label }} ({{ number_format((float) $payslip->net_salary, 2) }})</option>@endforeach</select></label>
        </div>
    </form>
    @if($payrollSelectedPayslip)
        <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Component</th><th>Type</th><th>Amount</th></tr></thead><tbody>
            @foreach($payrollSelectedPayslip->lines ?? [] as $line)
                <tr><td>{{ $line['name'] }}</td><td>{{ ucfirst($line['type']) }}</td><td>{{ number_format((float) $line['amount'], 2) }}</td></tr>
            @endforeach
            <tr><td><strong>Gross salary</strong></td><td></td><td><strong>{{ number_format((float) $payrollSelectedPayslip->gross_salary, 2) }}</strong></td></tr>
            <tr><td><strong>Net salary</strong></td><td></td><td><strong>{{ number_format((float) $payrollSelectedPayslip->net_salary, 2) }}</strong></td></tr>
        </tbody></table></div>
        <p>Employee: {{ $payrollSelectedPayslip->employee_name }} · Period: {{ $payrollSelectedPayslip->payrollRun?->period_label }} · Status: {{ ucfirst($payrollSelectedPayslip->status) }}{{ $payrollSelectedPayslip->payment_reference ? ' · Ref '.$payrollSelectedPayslip->payment_reference : '' }}</p>
    @else
        <div class="operations-empty"><strong>No payslip selected</strong><span>Choose a payslip above. Generate a payroll run first if none are listed.</span></div>
    @endif
</section>
@endif

@if ($screen === 'payment-history')
<section class="module-card operations-list-card" id="payroll-payment-history-form">
    <div class="module-card__heading"><div><h2>Payment history</h2><p>Paid payslips for {{ $school->name }}.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Period</th><th>Payment date</th><th>Reference</th><th>Net paid</th></tr></thead><tbody>
        @forelse($payrollPayslips->where('status', \App\Models\Payslip::STATUS_PAID) as $payslip)
            <tr>
                <td><strong>{{ $payslip->employee_name }}</strong></td><td>{{ $payslip->payrollRun?->period_label ?: '—' }}</td>
                <td>{{ $payslip->payment_date?->format('d M Y') ?: '—' }}</td><td>{{ $payslip->payment_reference ?: '—' }}</td>
                <td>{{ number_format((float) $payslip->net_salary, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No payments yet</strong><span>Mark an approved run as paid to record payment history.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif
