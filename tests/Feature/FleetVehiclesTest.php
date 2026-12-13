<?php

use App\Features\Fleet\Domain\Contracts\TripAssignmentCheckerInterface;
use App\Features\Fleet\Infrastructure\Persistence\Models\Vehicle;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('an admin can register a vehicle for a driver', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $driver = User::factory()->driver()->create();

    $this->postJson('/api/vehicles', [
        'user_id' => $driver->id,
        'type' => 'hilux',
        'model' => 'Toyota Hilux',
        'plate_number' => '123456',
        'max_load_kg' => 1200,
    ])->assertCreated()
        ->assertJsonPath('vehicle.user_id', $driver->id)
        ->assertJsonPath('vehicle.type', 'hilux')
        ->assertJsonPath('vehicle.type_label', 'هيلوكس')
        ->assertJsonPath('vehicle.model', 'Toyota Hilux')
        ->assertJsonPath('vehicle.plate_number', '123456')
        ->assertJsonPath('vehicle.status', 'active')
        ->assertJsonPath('vehicle.max_load_kg', 1200);

    $this->assertDatabaseHas('vehicles', [
        'user_id' => $driver->id,
        'plate_number' => '123456',
        'type' => 'hilux',
    ]);
});

test('a vehicle plate number must be unique', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $existing = Vehicle::factory()->create(['plate_number' => '555111']);

    $this->postJson('/api/vehicles', [
        'user_id' => $existing->user_id,
        'type' => 'truck',
        'model' => 'Toyota Hiace',
        'plate_number' => '555111',
        'max_load_kg' => 900,
    ])->assertUnprocessable()->assertJsonValidationErrors('plate_number');
});

test('a vehicle cannot be registered to a user without the driver role', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $customer = User::factory()->create();
    $employee = User::factory()->employee()->create();

    foreach ([$customer->id, $employee->id] as $userId) {
        $this->postJson('/api/vehicles', [
            'user_id' => $userId,
            'type' => 'truck',
            'model' => 'Mitsubishi Canter',
            'plate_number' => '777'.$userId,
            'max_load_kg' => 3000,
        ])->assertUnprocessable()->assertJsonValidationErrors('user_id');
    }
});

test('creating a vehicle validates type, status and load', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $driver = User::factory()->driver()->create();

    $this->postJson('/api/vehicles', [
        'user_id' => $driver->id,
        'type' => 'airplane',
        'model' => 'Boeing',
        'plate_number' => '999999',
        'status' => 'flying',
        'max_load_kg' => -5,
    ])->assertUnprocessable()->assertJsonValidationErrors(['type', 'status', 'max_load_kg']);
});

test('a non-admin cannot manage vehicles', function () {
    $driver = User::factory()->driver()->create();
    $vehicle = Vehicle::factory()->create(['user_id' => $driver->id]);

    Sanctum::actingAs($driver);

    $this->getJson('/api/vehicles')->assertForbidden();
    $this->getJson("/api/vehicles/{$vehicle->id}")->assertForbidden();
    $this->postJson('/api/vehicles', [
        'user_id' => $driver->id,
        'type' => 'truck',
        'model' => 'Toyota Hiace',
        'plate_number' => '111222',
        'max_load_kg' => 800,
    ])->assertForbidden();
    $this->deleteJson("/api/vehicles/{$vehicle->id}")->assertForbidden();
});

test('guests cannot access vehicle endpoints', function () {
    $this->getJson('/api/vehicles')->assertUnauthorized();
    $this->getJson('/api/driver/vehicle')->assertUnauthorized();
    $this->getJson('/api/drivers')->assertUnauthorized();
});

test('an admin can list vehicles and filter by driver and status', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $driverA = User::factory()->driver()->create();
    $driverB = User::factory()->driver()->create();

    Vehicle::factory()->create(['user_id' => $driverA->id, 'status' => 'active']);
    Vehicle::factory()->create(['user_id' => $driverA->id, 'status' => 'maintenance']);
    Vehicle::factory()->create(['user_id' => $driverB->id, 'status' => 'active']);

    $this->getJson('/api/vehicles')
        ->assertOk()
        ->assertJsonCount(3, 'data');

    $this->getJson("/api/vehicles?user_id={$driverA->id}")
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/vehicles?status=maintenance')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', 'maintenance');
});

test('an admin can show, update and delete a vehicle', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $vehicle = Vehicle::factory()->create(['status' => 'active']);
    $otherDriver = User::factory()->driver()->create();

    $this->getJson("/api/vehicles/{$vehicle->id}")
        ->assertOk()
        ->assertJsonPath('vehicle.id', $vehicle->id);

    $this->putJson("/api/vehicles/{$vehicle->id}", [
        'user_id' => $otherDriver->id,
        'status' => 'maintenance',
        'max_load_kg' => 2500,
    ])->assertOk()
        ->assertJsonPath('vehicle.user_id', $otherDriver->id)
        ->assertJsonPath('vehicle.status', 'maintenance')
        ->assertJsonPath('vehicle.max_load_kg', 2500);

    $this->deleteJson("/api/vehicles/{$vehicle->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Vehicle deleted.');

    $this->assertDatabaseMissing('vehicles', ['id' => $vehicle->id]);
    $this->getJson("/api/vehicles/{$vehicle->id}")->assertNotFound();
});

test('updating a vehicle to another vehicle plate is rejected', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $first = Vehicle::factory()->create(['plate_number' => '101010']);
    $second = Vehicle::factory()->create(['plate_number' => '202020']);

    $this->putJson("/api/vehicles/{$second->id}", [
        'plate_number' => $first->plate_number,
    ])->assertUnprocessable()->assertJsonValidationErrors('plate_number');
});

test('reassigning a vehicle to a non-driver is rejected', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $vehicle = Vehicle::factory()->create();
    $customer = User::factory()->create();

    $this->putJson("/api/vehicles/{$vehicle->id}", [
        'user_id' => $customer->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('user_id');
});

test('a vehicle assigned to an active trip cannot be deleted', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $vehicle = Vehicle::factory()->create();

    // Phase-4 seam: swap in a checker that reports an active trip.
    $this->app->bind(TripAssignmentCheckerInterface::class, fn () => new class implements TripAssignmentCheckerInterface
    {
        public function vehicleHasActiveTrip(int $vehicleId): bool
        {
            return true;
        }
    });

    $this->deleteJson("/api/vehicles/{$vehicle->id}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('vehicle');

    $this->assertDatabaseHas('vehicles', ['id' => $vehicle->id]);
});

test('a driver can read their own vehicles', function () {
    $driver = User::factory()->driver()->create();
    $own = Vehicle::factory()->create(['user_id' => $driver->id, 'plate_number' => '314159']);
    Vehicle::factory()->create();

    Sanctum::actingAs($driver);

    $this->getJson('/api/driver/vehicle')
        ->assertOk()
        ->assertJsonCount(1, 'vehicles')
        ->assertJsonPath('vehicles.0.id', $own->id)
        ->assertJsonPath('vehicles.0.plate_number', '314159');
});

test('a driver without vehicles gets an honest empty list', function () {
    Sanctum::actingAs(User::factory()->driver()->create());

    $this->getJson('/api/driver/vehicle')
        ->assertOk()
        ->assertJsonPath('vehicles', []);
});

test('a non-driver cannot use the driver vehicle endpoint', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/driver/vehicle')->assertForbidden();

    Sanctum::actingAs(User::factory()->employee()->create());
    $this->getJson('/api/driver/vehicle')->assertForbidden();

    Sanctum::actingAs(User::factory()->courier()->create());
    $this->getJson('/api/driver/vehicle')->assertForbidden();
});

test('the vehicle type catalog starts with Ahmed\'s three types', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->getJson('/api/admin/vehicle-types')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.code', 'truck')
        ->assertJsonPath('data.0.name_ar', 'شاحنة')
        ->assertJsonPath('data.1.code', 'hilux')
        ->assertJsonPath('data.1.name_ar', 'هيلوكس')
        ->assertJsonPath('data.2.code', 'motorcycle')
        ->assertJsonPath('data.2.name_ar', 'دراجة نارية');
});

test('the admin adds another vehicle type and registers a vehicle with it', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $driver = User::factory()->driver()->create();

    $created = $this->postJson('/api/admin/vehicle-types', [
        'name_ar' => 'دباب',
        'name_en' => 'Dabbab',
    ])->assertCreated()
        ->assertJsonPath('vehicle_type.code', 'dabbab')
        ->assertJsonPath('vehicle_type.name_ar', 'دباب')
        ->json('vehicle_type');

    $this->postJson('/api/vehicles', [
        'user_id' => $driver->id,
        'type' => $created['code'],
        'model' => 'Suzuki Carry',
        'plate_number' => '654321',
        'max_load_kg' => 500,
    ])->assertCreated()
        ->assertJsonPath('vehicle.type', 'dabbab')
        ->assertJsonPath('vehicle.type_label', 'دباب');

    // In use: cannot be deleted.
    $this->deleteJson("/api/admin/vehicle-types/{$created['id']}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('vehicle_type');

    // Duplicate Arabic name is refused.
    $this->postJson('/api/admin/vehicle-types', ['name_ar' => 'دباب'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name_ar');
});

test('an unused vehicle type can be deleted', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $created = $this->postJson('/api/admin/vehicle-types', ['name_ar' => 'جمل'])
        ->assertCreated()
        ->json('vehicle_type');

    $this->deleteJson("/api/admin/vehicle-types/{$created['id']}")->assertOk();
    $this->getJson('/api/admin/vehicle-types')->assertJsonCount(3, 'data');
});
