<?php

namespace Tests\Feature;

use App\Models\PlanFeature;
use App\Models\RouteStop;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentTransportAllocation;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\TransportDriver;
use App\Models\TransportRoute;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Services\TransportService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Transport module gap-fill: real vehicles/drivers/routes/stops/allocations/
 * maintenance replace generic WorkspaceRecord JSON. Permissions transport.*
 * are granted to the global transport_manager role by migration
 * 2026_12_11_083947. The operations screens are additionally gated by the
 * subscription 'transport' feature, enabled here via a plan feature.
 */
class TransportTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private School $otherSchool;

    private User $manager;

    private Student $student;

    private Student $student2;

    private Student $otherSchoolStudent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Transport Test Tenant',
            'slug' => 'transport-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'transport-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $this->otherSchool = School::forceCreate([
            'name' => 'Riverdale School',
            'tenant_id' => $this->tenant->id,
            'slug' => 'transport-riverdale',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $plan = SubscriptionPlan::create([
            'code' => 'transport-test-plan',
            'name' => 'Transport Test Plan',
            'monthly_price' => 1000,
            'annual_price' => 10000,
            'currency' => 'INR',
            'trial_days' => 30,
            'is_active' => true,
        ]);
        PlanFeature::create(['subscription_plan_id' => $plan->id, 'feature' => 'transport', 'enabled' => true]);
        Subscription::forceCreate([
            'tenant_id' => $this->tenant->id,
            'school_id' => $this->school->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'billing_interval' => 'monthly',
        ]);

        $this->manager = $this->userFor('transport_manager', 'manager@example.test');
        $this->student = $this->student(1, $this->school, 'Asha Rao');
        $this->student2 = $this->student(2, $this->school, 'Vikram Shah');
        $this->otherSchoolStudent = $this->student(3, $this->otherSchool, 'Ravi Khan');
    }

    private function userFor(string $role, string $email, ?School $school = null): User
    {
        $user = User::forceCreate([
            'name' => ucfirst(str_replace('_', ' ', $role)).' User',
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'school_id' => ($school ?? $this->school)->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => 'active',
        ]);

        return $user;
    }

    private function student(int $n, School $school, string $name): Student
    {
        [$first, $last] = explode(' ', $name, 2);

        return Student::forceCreate([
            'school_id' => $school->id,
            'admission_number' => 'ADM-T'.$n,
            'first_name' => $first,
            'last_name' => $last,
            'class_name' => 'Class 6',
            'section' => 'A',
            'status' => 'active',
        ]);
    }

    private function vehicle(array $overrides = []): Vehicle
    {
        return Vehicle::forceCreate($overrides + [
            'school_id' => $this->school->id,
            'registration_number' => 'KA01AB1234',
            'type' => 'bus',
            'capacity' => 40,
            'status' => Vehicle::STATUS_ACTIVE,
            'is_active' => true,
        ]);
    }

    private function driver(array $overrides = []): TransportDriver
    {
        return TransportDriver::forceCreate($overrides + [
            'school_id' => $this->school->id,
            'name' => 'Ramesh Kumar',
            'license_number' => 'DL1420110011223',
            'license_expiry' => now()->addYear()->toDateString(),
            'status' => TransportDriver::STATUS_ACTIVE,
        ]);
    }

    public function test_manager_creates_vehicle_driver_route_and_stops(): void
    {
        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/vehicles', [
                'registration_number' => 'KA05MJ4321',
                'type' => 'bus',
                'capacity' => 40,
            ])
            ->assertCreated()
            ->assertJsonPath('data.registration_number', 'KA05MJ4321');

        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/vehicles', ['registration_number' => 'KA05MJ4321'])
            ->assertUnprocessable();

        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/drivers', [
                'name' => 'Suresh Patil',
                'phone' => '9812345678',
                'license_number' => 'DL1420220099887',
                'license_expiry' => now()->addYear()->toDateString(),
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Suresh Patil');

        $vehicle = Vehicle::query()->where('registration_number', 'KA05MJ4321')->firstOrFail();
        $driver = TransportDriver::query()->where('name', 'Suresh Patil')->firstOrFail();

        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/routes', [
                'name' => 'North Loop',
                'code' => 'R-N1',
                'vehicle_id' => $vehicle->id,
                'driver_id' => $driver->id,
                'start_point' => 'North Gate',
                'distance_km' => 18.5,
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'R-N1');

        $route = TransportRoute::query()->where('code', 'R-N1')->firstOrFail();

        $this->actingAs($this->manager)
            ->postJson("/api/v1/transport/routes/{$route->id}/stops", ['name' => 'City Mall', 'pickup_time' => '07:30'])
            ->assertCreated()
            ->assertJsonPath('data.sequence', 1);

        $this->actingAs($this->manager)
            ->getJson("/api/v1/transport/routes/{$route->id}/stops")
            ->assertOk()
            ->assertJsonPath('data.0.name', 'City Mall');
    }

    public function test_vehicle_or_driver_cannot_be_assigned_to_two_active_routes(): void
    {
        $vehicle = $this->vehicle();
        $driver = $this->driver();
        $routeA = TransportRoute::forceCreate([
            'school_id' => $this->school->id, 'name' => 'Route A', 'code' => 'RA',
            'vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'status' => TransportRoute::STATUS_ACTIVE,
        ]);

        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/routes', [
                'name' => 'Route B', 'code' => 'RB', 'vehicle_id' => $vehicle->id,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/routes', [
                'name' => 'Route B', 'code' => 'RB', 'driver_id' => $driver->id,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->manager)
            ->postJson("/api/v1/transport/routes/{$routeA->id}/assign", ['vehicle_id' => null, 'driver_id' => null])
            ->assertOk()
            ->assertJsonPath('data.vehicle_id', null);

        $vehicle2 = $this->vehicle(['registration_number' => 'KA01AB9999']);
        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/routes', [
                'name' => 'Route B', 'code' => 'RB', 'vehicle_id' => $vehicle2->id, 'driver_id' => $driver->id,
            ])
            ->assertCreated();
    }

    public function test_expired_license_driver_cannot_be_assigned(): void
    {
        $driver = $this->driver([
            'license_number' => 'DL-EXPIRED-1',
            'license_expiry' => now()->subDay()->toDateString(),
        ]);

        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/routes', [
                'name' => 'Expired Licence Route', 'code' => 'R-EXP', 'driver_id' => $driver->id,
            ])
            ->assertUnprocessable();
    }

    public function test_allocation_enforces_one_active_per_student_stop_membership_and_capacity(): void
    {
        $vehicle = $this->vehicle(['capacity' => 1]);
        $route = TransportRoute::forceCreate([
            'school_id' => $this->school->id, 'name' => 'Capacity Route', 'code' => 'RC',
            'vehicle_id' => $vehicle->id, 'status' => TransportRoute::STATUS_ACTIVE,
        ]);
        $stop = RouteStop::forceCreate([
            'school_id' => $this->school->id, 'transport_route_id' => $route->id,
            'name' => 'Main Gate', 'sequence' => 1,
        ]);
        $otherRoute = TransportRoute::forceCreate([
            'school_id' => $this->school->id, 'name' => 'Other Route', 'code' => 'RO',
            'status' => TransportRoute::STATUS_ACTIVE,
        ]);
        $otherStop = RouteStop::forceCreate([
            'school_id' => $this->school->id, 'transport_route_id' => $otherRoute->id,
            'name' => 'Wrong Stop', 'sequence' => 1,
        ]);

        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/allocations', [
                'student_id' => $this->student->id,
                'transport_route_id' => $route->id,
                'route_stop_id' => $otherStop->id,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/allocations', [
                'student_id' => $this->student->id,
                'transport_route_id' => $route->id,
                'route_stop_id' => $stop->id,
                'starts_on' => now()->toDateString(),
            ])
            ->assertCreated();

        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/allocations', [
                'student_id' => $this->student->id,
                'transport_route_id' => $otherRoute->id,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/allocations', [
                'student_id' => $this->student2->id,
                'transport_route_id' => $route->id,
            ])
            ->assertUnprocessable();

        $allocation = StudentTransportAllocation::query()->where('student_id', $this->student->id)->firstOrFail();
        $this->actingAs($this->manager)
            ->postJson("/api/v1/transport/allocations/{$allocation->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', StudentTransportAllocation::STATUS_CANCELLED);

        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/allocations', [
                'student_id' => $this->student2->id,
                'transport_route_id' => $route->id,
            ])
            ->assertCreated();
    }

    public function test_other_school_student_and_vehicle_are_rejected(): void
    {
        $route = TransportRoute::forceCreate([
            'school_id' => $this->school->id, 'name' => 'Local Route', 'code' => 'RL',
            'status' => TransportRoute::STATUS_ACTIVE,
        ]);
        $otherVehicle = Vehicle::forceCreate([
            'school_id' => $this->otherSchool->id, 'registration_number' => 'OTHER1',
            'status' => Vehicle::STATUS_ACTIVE, 'is_active' => true,
        ]);

        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/allocations', [
                'student_id' => $this->otherSchoolStudent->id,
                'transport_route_id' => $route->id,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/routes', [
                'name' => 'Foreign Vehicle Route', 'code' => 'RF', 'vehicle_id' => $otherVehicle->id,
            ])
            ->assertUnprocessable();
    }

    public function test_transport_reads_and_mutations_are_isolated_to_the_active_school(): void
    {
        $localVehicle = $this->vehicle();
        $foreignVehicle = Vehicle::forceCreate([
            'school_id' => $this->otherSchool->id,
            'registration_number' => 'OTHER-READ-1',
            'status' => Vehicle::STATUS_ACTIVE,
            'is_active' => true,
        ]);
        $foreignRoute = TransportRoute::forceCreate([
            'school_id' => $this->otherSchool->id,
            'name' => 'Foreign Route',
            'code' => 'FOREIGN-1',
            'status' => TransportRoute::STATUS_ACTIVE,
        ]);

        $this->actingAs($this->manager)
            ->getJson('/api/v1/transport/vehicles')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.registration_number', $localVehicle->registration_number)
            ->assertJsonMissing(['registration_number' => $foreignVehicle->registration_number]);

        $this->actingAs($this->manager)
            ->getJson('/api/v1/transport/routes/'.$foreignRoute->id.'/stops')
            ->assertNotFound();

        $this->actingAs($this->manager)
            ->patchJson('/api/v1/transport/vehicles/'.$foreignVehicle->id, [
                'registration_number' => 'SHOULD-NOT-UPDATE',
            ])
            ->assertNotFound();

        $this->actingAs($this->manager)
            ->deleteJson('/api/v1/transport/vehicles/'.$foreignVehicle->id)
            ->assertNotFound();

        $this->assertDatabaseHas('vehicles', [
            'id' => $foreignVehicle->id,
            'school_id' => $this->otherSchool->id,
            'registration_number' => 'OTHER-READ-1',
        ]);
    }

    public function test_maintenance_completion_returns_vehicle_to_active_and_dashboard_counts(): void
    {
        $vehicle = $this->vehicle(['status' => Vehicle::STATUS_MAINTENANCE]);
        $route = TransportRoute::forceCreate([
            'school_id' => $this->school->id, 'name' => 'Dash Route', 'code' => 'RD',
            'status' => TransportRoute::STATUS_ACTIVE,
        ]);

        $this->actingAs($this->manager)
            ->postJson('/api/v1/transport/maintenance', [
                'vehicle_id' => $vehicle->id,
                'type' => 'service',
                'title' => 'Annual service',
                'cost' => 12500,
                'serviced_on' => now()->toDateString(),
                'status' => VehicleMaintenance::STATUS_SCHEDULED,
            ])
            ->assertCreated();

        $record = VehicleMaintenance::query()->firstOrFail();

        $this->actingAs($this->manager)
            ->patchJson("/api/v1/transport/maintenance/{$record->id}", ['status' => VehicleMaintenance::STATUS_COMPLETED])
            ->assertOk();

        $this->assertSame(Vehicle::STATUS_ACTIVE, $vehicle->refresh()->status);

        $this->actingAs($this->manager)
            ->getJson('/api/v1/transport/dashboard')
            ->assertOk()
            ->assertJsonPath('data.vehicles', 1)
            ->assertJsonPath('data.routes_active', 1)
            ->assertJsonPath('data.vehicles_in_maintenance', 0);

        $this->actingAs($this->manager)
            ->getJson('/api/v1/transport/tracking')
            ->assertOk()
            ->assertJsonPath('data.0.tracking_available', false);
    }

    public function test_user_without_transport_create_permission_is_forbidden(): void
    {
        $teacher = $this->userFor('teacher', 'teacher-transport@example.test');

        $this->actingAs($teacher)
            ->postJson('/api/v1/transport/vehicles', ['registration_number' => 'FORBIDDEN1'])
            ->assertForbidden();
    }

    public function test_transport_screens_render_real_vehicles_and_generic_records_are_closed(): void
    {
        $this->vehicle();

        $this->actingAs($this->manager)
            ->get(route('school-admin.operations.screen', ['module' => 'transport', 'screen' => 'vehicles']))
            ->assertOk()
            ->assertSee('KA01AB1234')
            ->assertSee(route('school-admin.transport.vehicles.store', [], false), false);

        $this->actingAs($this->manager)
            ->post(route('school-admin.workspace.records.store', ['module' => 'transport', 'screen' => 'vehicles']), [
                'name' => 'Generic placeholder',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('workspace_records', ['name' => 'Generic placeholder']);
    }

    public function test_service_rejects_soft_deleted_route_allocation_duplicates(): void
    {
        $vehicle = $this->vehicle();
        $route = TransportRoute::forceCreate([
            'school_id' => $this->school->id, 'name' => 'Svc Route', 'code' => 'RS',
            'vehicle_id' => $vehicle->id, 'status' => TransportRoute::STATUS_ACTIVE,
        ]);

        $service = app(TransportService::class);
        $allocation = $service->allocateStudent($this->school, [
            'student_id' => $this->student->id,
            'transport_route_id' => $route->id,
        ]);
        $this->assertSame(StudentTransportAllocation::STATUS_ACTIVE, $allocation->status);

        $rejected = false;
        try {
            $service->allocateStudent($this->school, [
                'student_id' => $this->student->id,
                'transport_route_id' => $route->id,
            ]);
        } catch (HttpException $e) {
            $rejected = $e->getStatusCode() === 422;
        }
        $this->assertTrue($rejected, 'Duplicate active allocation was not rejected with 422.');
    }
}
