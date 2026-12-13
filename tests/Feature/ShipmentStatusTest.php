<?php

use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Customer;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('the shipment status enum is Ahmed\'s seven journey states plus two exceptions', function () {
    $values = array_map(fn (ShipmentStatus $status) => $status->value, ShipmentStatus::cases());

    expect($values)->toBe([
        'awaiting_pickup',
        'to_source_branch',
        'at_source_branch',
        'in_transit',
        'at_destination_branch',
        'out_for_delivery',
        'delivered',
        'cancelled',
        'on_hold',
    ]);

    // His labels verbatim.
    expect(ShipmentStatus::AwaitingPickup->label())->toBe('بانتظار مندوب استلام الشحنة')
        ->and(ShipmentStatus::ToSourceBranch->label())->toBe('في طريقها إلى فرع الإرسال')
        ->and(ShipmentStatus::AtSourceBranch->label())->toBe('في فرع الإرسال')
        ->and(ShipmentStatus::InTransit->label())->toBe('في الطريق إلى فرع الوجهة')
        ->and(ShipmentStatus::AtDestinationBranch->label())->toBe('في فرع الوجهة')
        ->and(ShipmentStatus::OutForDelivery->label())->toBe('في طريقها إلى المستلم')
        ->and(ShipmentStatus::Delivered->label())->toBe('تم التسليم')
        ->and(ShipmentStatus::Cancelled->label())->toBe('ملغاة')
        ->and(ShipmentStatus::OnHold->label())->toBe('معلقة');

    expect(ShipmentStatus::Delivered->isTerminal())->toBeTrue()
        ->and(ShipmentStatus::Cancelled->isTerminal())->toBeTrue()
        ->and(ShipmentStatus::OnHold->isTerminal())->toBeFalse();
});

test('a shipment can carry a new status and be filtered by it', function () {
    $user = User::factory()->create();
    $customer = Customer::factory()->create(['user_id' => $user->id]);

    Shipment::create([
        'tracking_number' => 'YB-STATUS1',
        'customer_id' => $customer->id,
        'status' => ShipmentStatus::AtSourceBranch,
        'recipient_name' => 'محمد عبدالله',
        'recipient_phone' => '777123456',
    ]);

    $shipment = Shipment::query()->firstOrFail();
    expect($shipment->status)->toBe(ShipmentStatus::AtSourceBranch);

    Sanctum::actingAs($user);

    $this->getJson('/api/customer/shipments?status=at_source_branch')
        ->assertOk()
        ->assertJsonPath('data.0.tracking_number', 'YB-STATUS1')
        ->assertJsonPath('data.0.status', 'at_source_branch')
        ->assertJsonPath('data.0.status_label', 'في فرع الإرسال');

    $this->getJson('/api/customer/shipments?status=out_for_delivery')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
