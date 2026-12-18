<?php

namespace App\Http\Controllers\Transport;

use App\Http\Requests\Transport\RouteAssignmentRequest;
use App\Http\Requests\Transport\RouteRequest;
use App\Http\Requests\Transport\StopRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RouteController extends TransportController
{
    public function store(RouteRequest $request): RedirectResponse
    {
        $this->transport->createRoute($request->school(), $request->validated());

        return back()->with('status', 'Route created.');
    }

    public function update(RouteRequest $request, int $route): RedirectResponse
    {
        $school = $request->school();
        $this->transport->updateRoute($school, $this->workspace->route($school, $route, 'update'), $request->validated());

        return back()->with('status', 'Route updated.');
    }

    public function assign(RouteAssignmentRequest $request, int $route): RedirectResponse
    {
        $school = $request->school();
        $data = $request->validated();
        $this->transport->assignRouteResources($school, $this->workspace->route($school, $route, 'update'), $data['vehicle_id'] ?? null, $data['driver_id'] ?? null);

        return back()->with('status', 'Vehicle and driver assigned.');
    }

    public function destroy(Request $request, int $route): RedirectResponse
    {
        $school = $request->school();
        $this->transport->deleteRoute($school, $this->workspace->route($school, $route, 'delete'));

        return back()->with('status', 'Route deleted.');
    }

    public function storeStop(StopRequest $request, int $route): RedirectResponse
    {
        $school = $request->school();
        $this->transport->createStop($school, $this->workspace->route($school, $route), $request->validated());

        return back()->with('status', 'Stop added to route.');
    }

    public function updateStop(StopRequest $request, int $stop): RedirectResponse
    {
        $school = $request->school();
        $this->transport->updateStop($school, $this->workspace->stop($school, $stop, 'update'), $request->validated());

        return back()->with('status', 'Stop updated.');
    }

    public function destroyStop(Request $request, int $stop): RedirectResponse
    {
        $school = $request->school();
        $this->transport->deleteStop($school, $this->workspace->stop($school, $stop, 'delete'));

        return back()->with('status', 'Stop deleted.');
    }
}
