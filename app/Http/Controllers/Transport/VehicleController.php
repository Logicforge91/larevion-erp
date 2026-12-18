<?php

namespace App\Http\Controllers\Transport;

use App\Http\Requests\Transport\DriverRequest;
use App\Http\Requests\Transport\VehicleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VehicleController extends TransportController
{
    public function store(VehicleRequest $request): RedirectResponse
    {
        $this->transport->createVehicle($request->school(), $request->validated());

        return back()->with('status', 'Vehicle added.');
    }

    public function update(VehicleRequest $request, int $vehicle): RedirectResponse
    {
        $school = $request->school();
        $this->transport->updateVehicle($school, $this->workspace->vehicle($school, $vehicle, 'update'), $request->validated());

        return back()->with('status', 'Vehicle updated.');
    }

    public function destroy(Request $request, int $vehicle): RedirectResponse
    {
        $school = $request->school();
        $this->transport->deleteVehicle($school, $this->workspace->vehicle($school, $vehicle, 'delete'));

        return back()->with('status', 'Vehicle deleted.');
    }

    public function storeDriver(DriverRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = $data['user_id'] ?? null;
        $this->transport->createDriver($request->school(), $data);

        return back()->with('status', 'Driver added.');
    }

    public function updateDriver(DriverRequest $request, int $driver): RedirectResponse
    {
        $school = $request->school();
        $data = $request->validated();
        $data['user_id'] = $data['user_id'] ?? null;
        $this->transport->updateDriver($school, $this->workspace->driver($school, $driver, 'update'), $data);

        return back()->with('status', 'Driver updated.');
    }

    public function destroyDriver(Request $request, int $driver): RedirectResponse
    {
        $school = $request->school();
        $this->transport->deleteDriver($school, $this->workspace->driver($school, $driver, 'delete'));

        return back()->with('status', 'Driver deleted.');
    }
}
