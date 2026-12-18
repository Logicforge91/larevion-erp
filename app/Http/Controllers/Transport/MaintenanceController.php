<?php

namespace App\Http\Controllers\Transport;

use App\Http\Requests\Transport\MaintenanceRequest;
use Illuminate\Http\RedirectResponse;

class MaintenanceController extends TransportController
{
    public function store(MaintenanceRequest $request): RedirectResponse
    {
        $school = $request->school();
        $data = $request->validated();
        $vehicle = $this->workspace->vehicle($school, (int) $data['vehicle_id']);
        unset($data['vehicle_id']);
        $this->transport->createMaintenance($school, $vehicle, $data);

        return back()->with('status', 'Maintenance record added.');
    }

    public function update(MaintenanceRequest $request, int $maintenance): RedirectResponse
    {
        $school = $request->school();
        $data = $request->validated();
        unset($data['vehicle_id']);
        $this->transport->updateMaintenance($school, $this->workspace->maintenance($school, $maintenance, 'update'), $data);

        return back()->with('status', 'Maintenance record updated.');
    }
}
