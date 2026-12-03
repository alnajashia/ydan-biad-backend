<?php

use App\Features\Fleet\Infrastructure\Persistence\Models\Vehicle;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('an admin can list drivers with their vehicle summaries', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $driverWithVehicle = User::factory()->driver()->create(['full_name' => 'سالم الحداد']);
    $driverWithoutVehicle = User::factory()->driver()->create();
    Vehicle::factory()->create([
        'user_id' => $driverWithVehicle->id,
        'plate_number' => '606060',
        'type' => 'truck',
    ]);

    // Non-driver users must not appear in the list.
    User::factory()->create();
    User::factory()->employee()->create();
    User::factory()->courier()->create();

    $response = $this->getJson('/api/drivers')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $drivers = collect($response->json('data'))->keyBy('id');

    $withVehicle = $drivers->get($driverWithVehicle->id);
    expect($withVehicle['full_name'])->toBe('سالم الحداد')
        ->and($withVehicle['status'])->toBe('active')
        ->and($withVehicle['vehicles'])->toHaveCount(1)
        ->and($withVehicle['vehicles'][0]['plate_number'])->toBe('606060')
        ->and($withVehicle['vehicles'][0]['type'])->toBe('truck');

    $withoutVehicle = $drivers->get($driverWithoutVehicle->id);
    expect($withoutVehicle['vehicles'])->toBe([]);
});

test('a non-admin cannot list drivers', function () {
    Sanctum::actingAs(User::factory()->driver()->create());
    $this->getJson('/api/drivers')->assertForbidden();

    Sanctum::actingAs(User::factory()->employee()->create());
    $this->getJson('/api/drivers')->assertForbidden();
});
