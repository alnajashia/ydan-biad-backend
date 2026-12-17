<?php

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\CustomerNotification;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Fleet\Infrastructure\Persistence\Models\Vehicle;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function keeperAccessKeeperFor(Branch $branch): User
{
    $user = User::factory()->create(['role' => UserRole::WarehouseKeeper]);
    Employee::factory()->create(['user_id' => $user->id, 'branch_id' => $branch->id]);

    return $user;
}

function keeperAccessTrip(Branch $source, Branch $destination, User $driver, int $shipmentCount = 1): array
{
    Sanctum::actingAs(User::factory()->admin()->create());

    $trip = test()->postJson('/api/trips', [
        'source_branch_id' => $source->id,
        'destination_branch_id' => $destination->id,
        'driver_user_id' => $driver->id,
    ])->assertCreated()->json('trip');

    $shipments = [];

    for ($i = 0; $i < $shipmentCount; $i++) {
        $shipment = tripsShipment($source, $destination, 'at_source_branch');
        test()->postJson("/api/trips/{$trip['id']}/shipments", [
            'shipment_id' => $shipment->id,
        ])->assertOk();
        $shipments[] = $shipment;
    }

    return [$trip, $shipments];
}

function keeperAccessDepart(array $trip, User $actor): string
{
    Sanctum::actingAs($actor);

    return test()->postJson("/api/trips/{$trip['id']}/depart")
        ->assertOk()
        ->assertJsonPath('trip.status', 'in_progress')
        ->json('otp_code');
}

function keeperAccessManagerFor(Branch $branch): User
{
    $user = User::factory()->branchManager()->create();
    Employee::factory()->create(['user_id' => $user->id, 'branch_id' => $branch->id]);

    return $user;
}

test('the bulk warehouse-transfer route is not shadowed by the single-transfer route', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $employee = tripsEmployeeFor($source);

    $shipments = [
        tripsShipment($source, $destination, 'at_source_branch'),
        tripsShipment($source, $destination, 'at_source_branch'),
    ];

    Sanctum::actingAs($employee);

    $this->postJson('/api/employee/shipments/transfer-to-warehouse', [
        'shipment_ids' => [$shipments[0]->id, $shipments[1]->id],
    ])
        ->assertOk()
        ->assertJsonPath('count', 2)
        ->assertJsonPath('message', 'Warehouse transfers initiated. Awaiting keeper confirmation.');

    foreach ($shipments as $shipment) {
        expect($shipment->fresh()->status->value)->toBe('at_source_branch');
        expect($shipment->fresh()->warehouse_state->value)->toBe('not_transferred');
    }
});

test('a destination-branch warehouse keeper can receive a trip with the trip OTP', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $driver = User::factory()->driver()->create();
    [$trip, $shipments] = keeperAccessTrip($source, $destination, $driver);
    $otpCode = keeperAccessDepart($trip, $driver);

    $keeper = keeperAccessKeeperFor($destination);

    Sanctum::actingAs($keeper);

    $this->postJson("/api/trips/{$trip['id']}/arrive", ['code' => $otpCode])
        ->assertOk()
        ->assertJsonPath('trip.status', 'completed');

    expect($shipments[0]->fresh()->status->value)->toBe('at_destination_branch');
});

test('a keeper arriving with the wrong trip OTP gets a 422', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $driver = User::factory()->driver()->create();
    [$trip] = keeperAccessTrip($source, $destination, $driver);
    keeperAccessDepart($trip, $driver);

    Sanctum::actingAs(keeperAccessKeeperFor($destination));

    $this->postJson("/api/trips/{$trip['id']}/arrive", ['code' => '000000'])
        ->assertStatus(422);
});

test('a keeper of another branch cannot receive the trip', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $third = tripsThirdBranch();
    $driver = User::factory()->driver()->create();
    [$trip] = keeperAccessTrip($source, $destination, $driver);
    $otpCode = keeperAccessDepart($trip, $driver);

    Sanctum::actingAs(keeperAccessKeeperFor($third));

    $this->postJson("/api/trips/{$trip['id']}/arrive", ['code' => $otpCode])
        ->assertForbidden();
});

test('a keeper lists only the trips touching their own branch', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $third = tripsThirdBranch();
    $fourth = tripsMakeBranch('إب', 'Ibb', 'فرع رابع للرحلات');
    $driver = User::factory()->driver()->create();

    [$ownTrip] = keeperAccessTrip($source, $destination, $driver);
    [$otherTrip] = keeperAccessTrip($third, $fourth, $driver);

    $keeper = keeperAccessKeeperFor($destination);

    Sanctum::actingAs($keeper);

    $ids = $this->getJson('/api/warehouse/trips')
        ->assertOk()
        ->json('data.*.id');

    expect($ids)->toContain($ownTrip['id']);
    expect($ids)->not->toContain($otherTrip['id']);

    $this->getJson("/api/warehouse/trips/{$ownTrip['id']}")->assertOk();
    $this->getJson("/api/warehouse/trips/{$otherTrip['id']}")->assertNotFound();
});

test('a branch manager lists only the trips touching their own branch', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $third = tripsThirdBranch();
    $driver = User::factory()->driver()->create();

    [$ownTrip] = keeperAccessTrip($source, $destination, $driver);
    [$otherTrip] = keeperAccessTrip($third, $destination, $driver);

    $manager = keeperAccessManagerFor($source);

    Sanctum::actingAs($manager);

    $ids = $this->getJson('/api/trips')
        ->assertOk()
        ->json('data.*.id');

    expect($ids)->toContain($ownTrip['id']);
    expect($ids)->not->toContain($otherTrip['id']);

    $this->getJson("/api/trips/{$otherTrip['id']}")->assertNotFound();

    // Admins still see every branch.
    Sanctum::actingAs(User::factory()->admin()->create());

    $adminIds = $this->getJson('/api/trips')->assertOk()->json('data.*.id');

    expect($adminIds)->toContain($ownTrip['id'], $otherTrip['id']);
});

test('creating a trip notifies the driver that a new trip was assigned', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $driver = User::factory()->driver()->create();

    Sanctum::actingAs(User::factory()->admin()->create());

    $trip = $this->postJson('/api/trips', [
        'source_branch_id' => $source->id,
        'destination_branch_id' => $destination->id,
        'driver_user_id' => $driver->id,
    ])->assertCreated()->json('trip');

    $notification = CustomerNotification::query()
        ->where('user_id', $driver->id)
        ->where('title', 'لديك رحلة توصيل جديدة')
        ->first();

    expect($notification)->not->toBeNull();
    expect($notification->body)->toContain($trip['trip_number']);
});

test('the trip resource exposes the OTP handover and receipt timestamps, never the code', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $driver = User::factory()->driver()->create();
    [$trip] = keeperAccessTrip($source, $destination, $driver);
    $otpCode = keeperAccessDepart($trip, $driver);

    Sanctum::actingAs(keeperAccessKeeperFor($source));

    $this->postJson("/api/trips/{$trip['id']}/verify-driver-handover", ['code' => $otpCode])
        ->assertOk();

    Sanctum::actingAs(User::factory()->admin()->create());

    $this->getJson("/api/trips/{$trip['id']}")
        ->assertOk()
        ->assertJsonPath('trip.otp_handed_over_at', fn ($value) => $value !== null)
        ->assertJsonMissing(['otp_code']);
});

test('keeper trip payloads carry branch names and vehicle plate, not only ids', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $driver = User::factory()->driver()->create(['full_name' => 'سائق الرحلة']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $driver->id,
        'plate_number' => 'YD-12345',
        'model' => 'Toyota Hilux',
    ]);

    Sanctum::actingAs(User::factory()->admin()->create());
    $trip = $this->postJson('/api/trips', [
        'source_branch_id' => $source->id,
        'destination_branch_id' => $destination->id,
        'driver_user_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
    ])->assertCreated()
        ->assertJsonPath('trip.driver_name', 'سائق الرحلة')
        ->assertJsonPath('trip.source_branch_name', $source->name)
        ->assertJsonPath('trip.destination_branch_name', $destination->name)
        ->assertJsonPath('trip.vehicle_plate', 'YD-12345')
        ->assertJsonPath('trip.vehicle_model', 'Toyota Hilux')
        ->json('trip');

    Sanctum::actingAs(keeperAccessKeeperFor($destination));

    $this->getJson('/api/warehouse/trips')
        ->assertOk()
        ->assertJsonPath('data.0.driver_name', 'سائق الرحلة')
        ->assertJsonPath('data.0.source_branch_name', $source->name)
        ->assertJsonPath('data.0.destination_branch_name', $destination->name)
        ->assertJsonPath('data.0.vehicle_plate', 'YD-12345');

    $this->getJson("/api/warehouse/trips/{$trip['id']}")
        ->assertOk()
        ->assertJsonPath('trip.driver_name', 'سائق الرحلة')
        ->assertJsonPath('trip.vehicle_plate', 'YD-12345');
});
