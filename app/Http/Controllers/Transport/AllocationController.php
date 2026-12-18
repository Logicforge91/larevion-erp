<?php

namespace App\Http\Controllers\Transport;

use App\Http\Requests\Transport\AllocationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AllocationController extends TransportController
{
    public function store(AllocationRequest $request): RedirectResponse
    {
        $this->transport->allocateStudent($request->school(), $request->validated());

        return back()->with('status', 'Student allocated to route.');
    }

    public function update(AllocationRequest $request, int $allocation): RedirectResponse
    {
        $school = $request->school();
        $this->transport->updateAllocation($school, $this->workspace->allocation($school, $allocation, 'update'), $request->validated());

        return back()->with('status', 'Allocation updated.');
    }

    public function cancel(Request $request, int $allocation): RedirectResponse
    {
        $school = $request->school();
        $this->transport->cancelAllocation($school, $this->workspace->allocation($school, $allocation, 'update'));

        return back()->with('status', 'Allocation cancelled.');
    }
}
