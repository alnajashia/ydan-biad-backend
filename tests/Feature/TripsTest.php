<?php

use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Fleet\Infrastructure\Persistence\Models\Vehicle;
use App\Features\Trips\Infrastructure\Persistence\Models\Trip;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('an admin can create a trip and receives a generated trip number', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $driver = User::factory()->driver()->create();

    $response = $this->postJson('/api/trips', [
        'source_branch_id' => tripsSourceBranch()->id,
        'destination_branch_id' => tripsDestinationBranch()->id,
        'driver_user_id' => $driver->id,
        'notes' => 'رحلة صباحية',
    ])->assertCreated()
        ->assertJsonPath('trip.status', 'scheduled')
        ->assertJsonPath('trip.driver_user_id', $driver->id)
        ->assertJsonPath('trip.created_by_employee_id', null)
        ->assertJsonPath('trip.shipments_count', 0)
        ->assertJsonPath('trip.total_weight', 0);

    expect($response->json('trip.trip_number'))->toMatch('/^TRP-\d{6}$/');
});

test('an employee creates trips only from their own branch and is recorded as creator', function () {
    $source = tripsSourceBranch();
    $employeeUser = tripsEmployeeFor($source);
    $employee = Employee::query()->where('user_id', $employeeUser->id)->firstOrFail();
    $driver = User::factory()->driver()->create();

    Sanctum::actingAs($employeeUser);

    $this->postJson('/api/trips', [
        'source_branch_id' => $source->id,
        'destination_branch_id' => tripsDestinationBranch()->id,
        'driver_user_id' => $driver->id,
    ])->assertCreated()
        ->assertJsonPath('trip.created_by_employee_id', $employee->id);

    $this->postJson('/api/trips', [
        'source_branch_id' => tripsDestinationBranch()->id,
        'destination_branch_id' => $source->id,
        'driver_user_id' => $driver->id,
    ])->assertForbidden();
});

test('customers and drivers cannot create trips', function () {
    $payload = [
        'source_branch_id' => tripsSourceBranch()->id,
        'destination_branch_id' => tripsDestinationBranch()->id,
        'driver_user_id' => User::factory()->driver()->create()->id,
    ];

    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/trips', $payload)->assertForbidden();

    Sanctum::actingAs(User::factory()->driver()->create());
    $this->postJson('/api/trips', $payload)->assertForbidden();
});

test('a trip cannot have the same source and destination branch', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $branch = tripsSourceBranch();

    $this->postJson('/api/trips', [
        'source_branch_id' => $branch->id,
        'destination_branch_id' => $branch->id,
        'driver_user_id' => User::factory()->driver()->create()->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('destination_branch_id');
});

test('the assigned user must hold the driver role', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/trips', [
        'source_branch_id' => tripsSourceBranch()->id,
        'destination_branch_id' => tripsDestinationBranch()->id,
        'driver_user_id' => User::factory()->create()->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('driver_user_id');
});

test('a trip vehicle must belong to the assigned driver', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $driver = User::factory()->driver()->create();
    $otherVehicle = Vehicle::factory()->create();
    $ownVehicle = Vehicle::factory()->create(['user_id' => $driver->id]);

    $this->postJson('/api/trips', [
        'source_branch_id' => tripsSourceBranch()->id,
        'destination_branch_id' => tripsDestinationBranch()->id,
        'driver_user_id' => $driver->id,
        'vehicle_id' => $otherVehicle->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('vehicle_id');

    $this->postJson('/api/trips', [
        'source_branch_id' => tripsSourceBranch()->id,
        'destination_branch_id' => tripsDestinationBranch()->id,
        'driver_user_id' => $driver->id,
        'vehicle_id' => $ownVehicle->id,
    ])->assertCreated()->assertJsonPath('trip.vehicle_id', $ownVehicle->id);
});

test('trips can be listed and filtered by status, branches and driver', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $driverA = User::factory()->driver()->create();
    $driverB = User::factory()->driver()->create();

    Trip::factory()->create(['source_branch_id' => $source->id, 'destination_branch_id' => $destination->id, 'driver_user_id' => $driverA->id]);
    Trip::factory()->inProgress()->create(['source_branch_id' => $source->id, 'destination_branch_id' => $destination->id, 'driver_user_id' => $driverB->id]);
    Trip::factory()->create(['source_branch_id' => $destination->id, 'destination_branch_id' => $source->id, 'driver_user_id' => $driverA->id]);

    $this->getJson('/api/trips')->assertOk()->assertJsonCount(3, 'data');
    $this->getJson('/api/trips?status=in_progress')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/trips?source_branch_id={$source->id}")->assertOk()->assertJsonCount(2, 'data');
    $this->getJson("/api/trips?destination_branch_id={$source->id}")->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/trips?driver_user_id={$driverB->id}")->assertOk()->assertJsonCount(1, 'data');
});

test('showing a trip exposes computed aggregates and its shipments', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $trip = Trip::factory()->create(['source_branch_id' => $source->id, 'destination_branch_id' => $destination->id]);

    $shipment = tripsShipment($source, $destination, 'at_source_branch', 3.5);
    $shipment->update(['trip_id' => $trip->id]);

    $this->getJson("/api/trips/{$trip->id}")
        ->assertOk()
        ->assertJsonPath('trip.shipments_count', 1)
        ->assertJsonPath('trip.total_weight', 3.5)
        ->assertJsonPath('trip.shipments.0.id', $shipment->id)
        ->assertJsonPath('trip.shipments.0.tracking_number', $shipment->tracking_number);
});

test('an admin can update a scheduled trip; a departed trip refuses updates', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $newDriver = User::factory()->driver()->create();
    $trip = Trip::factory()->create();

    $this->patchJson("/api/trips/{$trip->id}", [
        'driver_user_id' => $newDriver->id,
        'notes' => 'تم التعديل',
    ])->assertOk()
        ->assertJsonPath('trip.driver_user_id', $newDriver->id)
        ->assertJsonPath('trip.notes', 'تم التعديل');

    $departed = Trip::factory()->inProgress()->create();

    $this->patchJson("/api/trips/{$departed->id}", ['notes' => 'متأخر'])
        ->assertUnprocessable()->assertJsonValidationErrors('status');
});

test('an employee of another branch cannot update a trip', function () {
    $trip = Trip::factory()->create(['source_branch_id' => tripsSourceBranch()->id]);
    Sanctum::actingAs(tripsEmployeeFor(tripsThirdBranch()));

    $this->patchJson("/api/trips/{$trip->id}", ['notes' => 'محاولة'])
        ->assertForbidden();
});

test('deleting a scheduled trip releases its shipments; an in-progress trip cannot be deleted', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $trip = Trip::factory()->create(['source_branch_id' => $source->id, 'destination_branch_id' => $destination->id]);
    $shipment = tripsShipment($source, $destination);
    $shipment->update(['trip_id' => $trip->id]);

    $this->deleteJson("/api/trips/{$trip->id}")->assertOk();

    expect(Trip::query()->find($trip->id))->toBeNull()
        ->and($shipment->fresh()->trip_id)->toBeNull();

    $active = Trip::factory()->inProgress()->create();
    $this->deleteJson("/api/trips/{$active->id}")
        ->assertUnprocessable()->assertJsonValidationErrors('status');
});

test('a driver lists and reads only their own trips', function () {
    $driver = User::factory()->driver()->create();
    $otherDriver = User::factory()->driver()->create();
    $own = Trip::factory()->create(['driver_user_id' => $driver->id]);
    $foreign = Trip::factory()->create(['driver_user_id' => $otherDriver->id]);

    Sanctum::actingAs($driver);

    $this->getJson('/api/driver/trips')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $own->id);

    $this->getJson("/api/driver/trips/{$own->id}")
        ->assertOk()
        ->assertJsonPath('trip.id', $own->id);

    $this->getJson("/api/driver/trips/{$foreign->id}")->assertNotFound();
});

test('a vehicle on an active trip cannot be deleted, but a completed trip frees it', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $vehicle = Vehicle::factory()->create();

    Trip::factory()->create(['vehicle_id' => $vehicle->id]);
    $this->deleteJson("/api/vehicles/{$vehicle->id}")
        ->assertUnprocessable()->assertJsonValidationErrors('vehicle');

    $vehicle2 = Vehicle::factory()->create();
    Trip::factory()->inProgress()->create(['vehicle_id' => $vehicle2->id]);
    $this->deleteJson("/api/vehicles/{$vehicle2->id}")
        ->assertUnprocessable()->assertJsonValidationErrors('vehicle');

    $vehicle3 = Vehicle::factory()->create();
    Trip::factory()->completed()->create(['vehicle_id' => $vehicle3->id]);
    $this->deleteJson("/api/vehicles/{$vehicle3->id}")->assertOk();
    expect(Vehicle::query()->find($vehicle3->id))->toBeNull();
});
