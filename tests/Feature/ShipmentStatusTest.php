<?php

use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Customer;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('the shipment status enum keeps the original six and adds the warehouse and delivery states', function () {
    $values = array_map(fn (ShipmentStatus $status) => $status->value, ShipmentStatus::cases());

    expect($values)->toContain(
        'pending',
        'in_transit',
        'at_branch',
        'delivered',
        'rejected',
        'cancelled',
        'in_warehouse',
        'out_for_delivery',
        'arrived_at_destination_branch',
        'awaiting_delivery',
    );
});

test('a shipment can carry a new status and be filtered by it', function () {
    $user = User::factory()->create();
    $customer = Customer::factory()->create(['user_id' => $user->id]);

    Shipment::create([
        'tracking_number' => 'YB-STATUS1',
        'customer_id' => $customer->id,
        'status' => ShipmentStatus::InWarehouse,
        'recipient_name' => 'محمد عبدالله',
        'recipient_phone' => '777123456',
    ]);

    $shipment = Shipment::query()->firstOrFail();
    expect($shipment->status)->toBe(ShipmentStatus::InWarehouse);

    Sanctum::actingAs($user);

    $this->getJson('/api/customer/shipments?status=in_warehouse')
        ->assertOk()
        ->assertJsonPath('data.0.tracking_number', 'YB-STATUS1')
        ->assertJsonPath('data.0.status', 'in_warehouse');

    $this->getJson('/api/customer/shipments?status=out_for_delivery')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
