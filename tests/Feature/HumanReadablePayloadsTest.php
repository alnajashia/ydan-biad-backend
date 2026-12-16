<?php

use App\Features\Customers\Infrastructure\Persistence\Models\Customer;
use App\Features\Customers\Infrastructure\Persistence\Models\CustomerNotification;
use App\Features\Trips\Infrastructure\Persistence\Models\Trip;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/*
 * Staff UIs (branch-manager web) must never show raw IDs: the customers,
 * notifications and trips payloads carry the human-readable names /
 * tracking numbers next to the ids they already exposed.
 */

test('the customers list carries each customer full name and phone from the linked user', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $user = User::factory()->create([
        'full_name' => 'أحمد محمد النجاشي',
        'phone' => '777123456',
    ]);
    $customer = Customer::factory()->create(['user_id' => $user->id]);
    Customer::factory()->count(2)->create();

    $response = $this->getJson('/api/customers')->assertOk();

    $row = collect($response->json('data'))->firstWhere('id', $customer->id);

    expect($row)->not->toBeNull()
        ->and($row['user_id'])->toBe($user->id)
        ->and($row['full_name'])->toBe('أحمد محمد النجاشي')
        ->and($row['phone'])->toBe('777123456');

    // Every row is populated, not just the first (eager-loaded, no N+1 gaps).
    foreach ($response->json('data') as $item) {
        expect($item['full_name'])->not->toBeEmpty()
            ->and($item['phone'])->not->toBeEmpty();
    }
});

test('showing one customer also carries full name and phone', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $user = User::factory()->create([
        'full_name' => 'سارة علي',
        'phone' => '733987654',
    ]);
    $customer = Customer::factory()->create(['user_id' => $user->id]);

    $this->getJson("/api/customers/{$customer->id}")
        ->assertOk()
        ->assertJsonPath('customer.full_name', 'سارة علي')
        ->assertJsonPath('customer.phone', '733987654');
});

test('notifications carry the related shipment tracking number, null when there is none', function () {
    $employee = User::factory()->employee()->create();
    Sanctum::actingAs($employee);

    $shipment = tripsShipment(tripsSourceBranch(), tripsDestinationBranch());

    $withShipment = CustomerNotification::create([
        'user_id' => $employee->id,
        'shipment_id' => $shipment->id,
        'title' => 'شحنة في الفرع',
        'body' => 'وصلت شحنة إلى فرعك.',
        'is_read' => false,
    ]);
    $withoutShipment = CustomerNotification::create([
        'user_id' => $employee->id,
        'title' => 'تنبيه عام',
        'body' => 'لا شحنة مرتبطة.',
        'is_read' => false,
    ]);

    $response = $this->getJson('/api/notifications')->assertOk();
    $rows = collect($response->json('data'))->keyBy('id');

    expect($rows[$withShipment->id]['shipment_id'])->toBe($shipment->id)
        ->and($rows[$withShipment->id]['shipment_tracking_number'])->toBe($shipment->tracking_number)
        ->and($rows[$withoutShipment->id]['shipment_id'])->toBeNull()
        ->and($rows[$withoutShipment->id]['shipment_tracking_number'])->toBeNull();

    // Marking read returns the same enriched shape.
    $this->postJson("/api/notifications/{$withShipment->id}/read")
        ->assertOk()
        ->assertJsonPath('notification.shipment_tracking_number', $shipment->tracking_number);
});

test('trips carry the driver name and phone nested and flat, keeping driver_user_id', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $driver = User::factory()->driver()->create([
        'full_name' => 'خالد السائق',
        'phone' => '711555222',
    ]);
    $trip = Trip::factory()->create(['driver_user_id' => $driver->id]);
    Trip::factory()->count(2)->create();

    $response = $this->getJson('/api/trips')->assertOk();
    $row = collect($response->json('data'))->firstWhere('id', $trip->id);

    expect($row)->not->toBeNull()
        ->and($row['driver_user_id'])->toBe($driver->id)
        ->and($row['driver'])->toBe([
            'id' => $driver->id,
            'full_name' => 'خالد السائق',
            'phone' => '711555222',
        ])
        ->and($row['driver_name'])->toBe('خالد السائق')
        ->and($row['driver_phone'])->toBe('711555222');

    foreach ($response->json('data') as $item) {
        expect($item['driver']['id'])->toBe($item['driver_user_id'])
            ->and($item['driver']['full_name'])->not->toBeEmpty()
            ->and($item['driver_name'])->toBe($item['driver']['full_name']);
    }

    $this->getJson("/api/trips/{$trip->id}")
        ->assertOk()
        ->assertJsonPath('trip.driver.id', $driver->id)
        ->assertJsonPath('trip.driver.full_name', 'خالد السائق')
        ->assertJsonPath('trip.driver.phone', '711555222')
        ->assertJsonPath('trip.driver_name', 'خالد السائق')
        ->assertJsonPath('trip.driver_phone', '711555222')
        ->assertJsonPath('trip.driver_user_id', $driver->id);
});
