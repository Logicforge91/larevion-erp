<?php

namespace App\Services;

use App\Models\School;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Support\Facades\DB;

class TransportMaintenanceService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(School $school, Vehicle $vehicle, array $data): VehicleMaintenance
    {
        $this->assertSchool($school, $vehicle);

        return DB::transaction(function () use ($school, $vehicle, $data): VehicleMaintenance {
            $record = VehicleMaintenance::create($data + [
                'school_id' => $school->getKey(),
                'vehicle_id' => $vehicle->getKey(),
            ]);
            if (isset($data['odometer_km']) && (int) $data['odometer_km'] > (int) $vehicle->odometer_km) {
                $vehicle->update(['odometer_km' => (int) $data['odometer_km']]);
            }
            $this->audit->record($school, 'transport.maintenance.created', VehicleMaintenance::class, $record->getKey(), ['vehicle_id' => $vehicle->getKey()]);

            return $record;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(School $school, VehicleMaintenance $record, array $data): VehicleMaintenance
    {
        $this->assertSchool($school, $record);

        return DB::transaction(function () use ($school, $record, $data): VehicleMaintenance {
            $record->update($data);
            if (($data['status'] ?? null) === VehicleMaintenance::STATUS_COMPLETED && $record->vehicle) {
                $record->vehicle->update(['status' => Vehicle::STATUS_ACTIVE]);
            }
            $this->audit->record($school, 'transport.maintenance.updated', VehicleMaintenance::class, $record->getKey());

            return $record->refresh();
        });
    }

    private function assertSchool(School $school, object $model): void
    {
        abort_unless((int) $model->school_id === (int) $school->getKey(), 404);
    }
}
